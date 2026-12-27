<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class CheckoutQuoteTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_checkout_discount_offers_update_as_availability_changes(): void
    {
        $this->getJson('/checkout/discount-offers')->assertRedirect();
        $this->travelTo(Carbon::parse('2026-12-22 09:51:00', 'UTC'));
        $customer = $this->createInventoryCustomer();
        $this->actingAs($customer);

        $response = $this->getJson('/checkout/discount-offers')->assertOk();
        $this->assertStringContainsString('chưa có mã', $response->json('html'));

        $discount = DiscountCode::create([
            'code' => 'LIVE20', 'type' => 'percent', 'value' => 20, 'usage_limit' => 5,
            'starts_at' => '2026-12-22 16:49:00', 'ends_at' => '2026-12-24 16:49:00',
            'active' => true, 'created_by' => $customer->id,
        ]);
        $response = $this->getJson('/checkout/discount-offers')->assertOk();
        $this->assertStringContainsString('LIVE20', $response->json('html'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $discount->update(['active' => false]);
        $response = $this->getJson('/checkout/discount-offers')->assertOk();
        $this->assertStringNotContainsString('LIVE20', $response->json('html'));
    }

    public function test_vietnam_wall_time_is_consistent_between_available_codes_and_quotes(): void
    {
        // 09:51 UTC is 16:51 in Vietnam. Existing form values are local wall times.
        $this->travelTo(Carbon::parse('2026-12-22 09:51:00', 'UTC'));
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 275000);
        $this->putInventoryCart($product, 1, $customer);
        $discount = DiscountCode::create([
            'code' => 'K107', 'type' => 'percent', 'value' => 20, 'usage_limit' => 5,
            'starts_at' => '2026-12-22 16:49:00', 'ends_at' => '2026-12-24 16:49:00',
            'active' => true, 'created_by' => $customer->id,
        ]);

        $this->actingAs($customer)->get('/checkout')->assertOk()->assertViewHas('availableDiscounts',
            fn ($codes) => $codes->contains('id', $discount->id));
        $this->assertSame('active', $discount->fresh()->availabilityStatus());
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'k107'])
            ->assertOk()->assertJsonPath('discount_amount', 55000);

        $this->travelTo(Carbon::parse('2026-12-22 09:48:59', 'UTC'));
        $this->get('/checkout')->assertOk()->assertViewHas('availableDiscounts',
            fn ($codes) => !$codes->contains('id', $discount->id));
        $this->assertSame('upcoming', $discount->fresh()->availabilityStatus());
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'K107'])
            ->assertUnprocessable()->assertJsonPath('errors.discount_code.0', 'Mã giảm giá chưa bắt đầu. Thời gian bắt đầu: 22/12/2026 16:49 (giờ Việt Nam).');

        // Both endpoints include the exact beginning and ending seconds.
        foreach (['2026-12-22 09:49:00', '2026-12-24 09:49:00'] as $instant) {
            $this->travelTo(Carbon::parse($instant, 'UTC'));
            $this->get('/checkout')->assertOk()->assertViewHas('availableDiscounts',
                fn ($codes) => $codes->contains('id', $discount->id));
            $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'K107'])->assertOk();
        }

        $this->travelTo(Carbon::parse('2026-12-24 09:49:01', 'UTC'));
        $this->get('/checkout')->assertOk()->assertViewHas('availableDiscounts',
            fn ($codes) => !$codes->contains('id', $discount->id));
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'K107'])
            ->assertUnprocessable()->assertJsonPath('errors.discount_code.0', 'Mã giảm giá đã hết hạn.');
    }

    public function test_admin_issued_local_time_is_consistent_with_customer_checkout(): void
    {
        $this->travelTo(Carbon::parse('2026-12-22 09:51:00', 'UTC'));
        $role = Role::firstOrCreate(['name' => 'staff']);
        $role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['name' => 'manage_discounts'])->id]);
        $admin = User::create(['name' => 'Admin', 'email' => 'discount-admin@example.test',
            'password' => 'test', 'status' => 'active', 'role_id' => $role->id]);

        $this->actingAs($admin, 'admin')->post(route('admin.discounts.store'), [
            'code' => ' k107 ', 'type' => 'percent', 'value' => '12.50', 'usage_limit' => 5,
            'starts_at' => '2026-12-22T16:49', 'ends_at' => '2026-12-24T16:49',
        ])->assertRedirect(route('admin.discounts.index'))->assertSessionHasNoErrors();
        $this->get(route('admin.discounts.index'))->assertOk()
            ->assertSee('K107')->assertSee('12,5%')->assertSee('Đang hoạt động')->assertSee('giờ Việt Nam');

        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 20000);
        $this->putInventoryCart($product, 1, $customer);
        $this->actingAs($customer, 'web')->get('/checkout')->assertOk()->assertViewHas('availableDiscounts',
            fn ($codes) => $codes->contains('code', 'K107'));
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'K107'])
            ->assertOk()->assertJsonPath('discount_amount', 2500);
    }

    public function test_quote_and_order_use_server_totals_and_consume_one_discount(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(5, 20000);
        $this->putInventoryCart($product, 2, $customer);
        $discount = $this->discount($customer->id);
        config(['shipping.default_fee' => 15000]);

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

    public function test_invalid_discount_code_input_is_rejected_by_each_checkout_path(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);
        $this->actingAs($customer);

        foreach ([['SAVE10'], str_repeat('A', 51)] as $invalidCode) {
            $payload = ['address_id' => $address->id, 'discount_code' => $invalidCode];
            $this->postJson('/checkout/quote', $payload)->assertUnprocessable()->assertJsonValidationErrors('discount_code');
            $this->postJson('/checkout/paypal/prepare', $payload)->assertUnprocessable()->assertJsonValidationErrors('discount_code');
            $this->post('/checkout', $payload + ['payment_method' => 'cash'])->assertSessionHasErrors('discount_code');
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('paypal_payment_attempts', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
    }

    public function test_expired_and_exhausted_codes_are_rejected_without_mutating_cart(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);
        $discount = $this->discount($customer->id);

        $this->actingAs($customer);
        $discount->update(['ends_at' => now(DiscountCode::TIMEZONE)->subSecond()]);
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'SAVE10'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_code');
        $discount->update(['ends_at' => now(DiscountCode::TIMEZONE)->addDay()]);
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
        config(['shipping.default_fee' => 15000]);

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
        config(['shipping.default_fee' => 15000]);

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

    public function test_shipping_quotes_change_with_address_and_order_keeps_quoted_fee(): void
    {
        config(['shipping.default_fee' => 15000, 'shipping.near_fee' => 25000, 'shipping.far_fee' => 35000]);
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $this->putInventoryCart($this->createInventoryProduct(5, 200000), 1, $customer);
        $discount = $this->discount($customer->id);
        $discount->update(['value' => 20000]);
        $this->actingAs($customer);

        foreach ([
            ['v2', '79', null, 15000, 'Cùng tỉnh/thành', 195000],
            ['v2', '75', null, 25000, 'Tỉnh lân cận', 205000],
            ['v2', '1', null, 35000, 'Tỉnh xa', 215000],
            ['v1', '79', '1', 15000, 'Cùng tỉnh/thành', 195000],
            ['v1', '74', '1', 25000, 'Tỉnh lân cận', 205000],
            ['v1', '1', '1', 35000, 'Tỉnh xa', 215000],
        ] as [$version, $province, $district, $fee, $label, $total]) {
            $address->update(['location_version' => $version, 'province_code' => $province, 'district_code' => $district]);
            $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'SAVE10'])
                ->assertOk()->assertJsonPath('shipping_fee', $fee)->assertJsonPath('shipping_zone_label', $label)
                ->assertJsonPath('discount_amount', 20000)->assertJsonPath('total', $total);
        }

        $this->post('/checkout', ['address_id' => $address->id, 'payment_method' => 'cash', 'discount_code' => 'SAVE10'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id, 'shipping_fee' => 35000, 'discount_amount' => 20000, 'total_price' => 215000,
        ]);
        config(['shipping.far_fee' => 50000]);
        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'shipping_fee' => 35000]);
    }

    public function test_incomplete_or_unknown_location_cannot_be_quoted_or_ordered(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct();
        $this->putInventoryCart($product, 1, $customer);
        $this->actingAs($customer);

        foreach ([
            ['location_version' => null, 'province_code' => null, 'ward_code' => null],
            ['location_version' => 'v1', 'province_code' => '79', 'district_code' => null, 'ward_code' => '1'],
            ['location_version' => 'v2', 'province_code' => '99999', 'ward_code' => '1'],
            ['location_version' => 'unknown', 'province_code' => '79', 'ward_code' => '1'],
        ] as $invalid) {
            $address->update($invalid);
            $this->postJson('/checkout/quote', ['address_id' => $address->id])
                ->assertUnprocessable()->assertJsonValidationErrors('address_id');
            $this->post('/checkout', ['address_id' => $address->id, 'payment_method' => 'cash'])
                ->assertSessionHasErrors('address_id');
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertInventoryCartQuantity($product, 1, $customer);
    }

    private function discount(int $creatorId): DiscountCode
    {
        return DiscountCode::create([
            'code' => 'SAVE10', 'type' => 'fixed', 'value' => 10000,
            'usage_limit' => 1, 'starts_at' => now(DiscountCode::TIMEZONE)->subDay(), 'ends_at' => now(DiscountCode::TIMEZONE)->addDay(),
            'active' => true, 'created_by' => $creatorId,
        ]);
    }
}
