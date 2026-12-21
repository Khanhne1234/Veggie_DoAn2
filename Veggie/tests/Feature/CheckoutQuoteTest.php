<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class CheckoutQuoteTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_quote_and_order_use_server_totals_and_consume_one_discount(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 20000);
        $this->putInventoryCart($product, 2, $customer);
        $discount = $this->discount($customer->id);
        config(['shipping.default_fee' => 15000, 'shipping.city_fees' => []]);

        $this->actingAs($customer)->postJson('/checkout/quote', [
            'address_id' => $address->id, 'discount_code' => 'save10',
        ])->assertOk()->assertJsonFragment([
            'subtotal' => 40000, 'discount_amount' => 10000, 'total' => 45000,
        ]);
        $this->assertSame(0, $discount->fresh()->used_count);

        $response = $this->post('/checkout', [
            'address_id' => $address->id, 'discount_code' => 'SAVE10',
            'payment_method' => 'cash', 'total' => 1,
        ]);
        $order = Order::where('user_id', $customer->id)->sole();
        $response->assertRedirect(route('orders.show', $order->id))
            ->assertSessionHas('checkout_success_order_id', $order->id)
            ->assertSessionHas('toastr.message', 'Đặt hàng thành công! Bạn sẽ thanh toán khi nhận hàng.');
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'payment_method' => 'cash', 'status' => 'pending']);
        $this->get(route('orders.show', $order->id))->assertOk()
            ->assertSee('Chi tiết đơn hàng #'.$order->id)
            ->assertSee('Bạn sẽ thanh toán khi nhận hàng.');
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id, 'shipping_fee' => 15000,
            'discount_amount' => 10000, 'total_price' => 45000, 'discount_code' => 'SAVE10',
        ]);
        $this->assertSame(1, $discount->fresh()->used_count);
        $this->assertEquals(3, $product->fresh()->stock);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $customer->id]);
    }

    public function test_expired_and_exhausted_codes_are_rejected_without_mutating_cart(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);
        $discount = $this->discount($customer->id);

        $this->actingAs($customer);
        $discount->update(['ends_at' => now()->subSecond()]);
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'SAVE10'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_code');
        $discount->update(['ends_at' => now()->addDay()]);
        $discount->used_count = $discount->usage_limit;
        $discount->save();
        $this->post('/checkout', ['address_id' => $address->id, 'discount_code' => 'SAVE10', 'payment_method' => 'cash'])
            ->assertSessionHasErrors('discount_code');
        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
        $this->assertEquals(5, $product->fresh()->stock);
    }

    public function test_foreign_address_is_rejected_by_quote_and_order(): void
    {
        $customer = $this->createInventoryCustomer();
        $other = $this->createInventoryCustomer();
        $foreignAddress = $this->createInventoryAddress($other);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);

        $this->actingAs($customer)->postJson('/checkout/quote', ['address_id' => $foreignAddress->id])->assertNotFound();
        $this->post('/checkout', ['address_id' => $foreignAddress->id, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('address_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
    }

    public function test_out_of_stock_does_not_consume_discount_or_create_order(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(1);
        $this->putInventoryCart($product, 2, $customer);
        $discount = $this->discount($customer->id);

        $this->actingAs($customer)->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'SAVE10'])
            ->assertUnprocessable()->assertJsonPath('valid', false);
        $this->post('/checkout', ['address_id' => $address->id, 'discount_code' => 'SAVE10', 'payment_method' => 'cash'])
            ->assertRedirect(route('cart'));
        $this->assertSame(0, $discount->fresh()->used_count);
        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 2, $customer);
    }

    public function test_cash_checkout_requires_a_current_quote_after_price_changes(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 20000);
        $this->putInventoryCart($product, 1, $customer);

        $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('quote');

        $this->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        $product->update(['price' => 25000]);
        $this->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('quote');
        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);

        $this->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        $response = $this->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash',
        ]);
        $response->assertRedirect(route('orders.show', Order::where('user_id', $customer->id)->sole()->id));
        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'total_price' => 40000]);
    }

    public function test_removing_a_discount_requotes_and_places_order_without_using_it(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 20000);
        $this->putInventoryCart($product, 2, $customer);
        $discount = $this->discount($customer->id);
        config(['shipping.default_fee' => 15000, 'shipping.city_fees' => []]);

        $this->actingAs($customer)->postJson('/checkout/quote', [
            'address_id' => $address->id, 'discount_code' => 'SAVE10',
        ])->assertOk()->assertJsonPath('total', 45000);

        $this->postJson('/checkout/quote', [
            'address_id' => $address->id, 'discount_code' => '',
        ])->assertOk()->assertJsonPath('discount_amount', 0)->assertJsonPath('total', 55000);

        $response = $this->post('/checkout', [
            'address_id' => $address->id, 'payment_method' => 'cash', 'discount_code' => '',
        ]);
        $response->assertRedirect(route('orders.show', Order::where('user_id', $customer->id)->sole()->id));
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id, 'discount_code' => null,
            'discount_amount' => 0, 'total_price' => 55000,
        ]);
        $this->assertSame(0, $discount->fresh()->used_count);
    }

    public function test_cash_checkout_requires_requote_when_shipping_fee_changes(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);
        config(['shipping.default_fee' => 15000, 'shipping.city_fees' => []]);

        $this->actingAs($customer)->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        config(['shipping.default_fee' => 25000]);
        $this->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('quote');
        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
    }

    public function test_cash_checkout_rejects_a_different_address_than_the_one_quoted(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $otherAddress = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);

        $this->actingAs($customer)->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        $this->post('/checkout', [
            'address_id' => $otherAddress->id,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('quote');

        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
    }

    private function discount(int $creatorId): DiscountCode
    {
        return DiscountCode::create([
            'code' => 'SAVE10', 'type' => 'fixed', 'value' => 10000,
            'usage_limit' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
            'active' => true, 'created_by' => $creatorId,
        ]);
    }
}
