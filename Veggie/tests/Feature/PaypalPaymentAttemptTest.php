<?php

namespace Tests\Feature;

use App\Models\PaypalPaymentAttempt;
use App\Models\DiscountCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class PaypalPaymentAttemptTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function setupCheckout(): array
    {
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
            'services.paypal.client_id' => 'sandbox-id', 'services.paypal.client_secret' => 'sandbox-secret',
            'shipping.default_fee' => 15000]);
        $user = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($user);
        $product = $this->createInventoryProduct(5, 31000);
        $this->putInventoryCart($product, 1, $user);
        $this->actingAs($user)->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        return [$user, $address, $product];
    }

    private function completedDetails(): array
    {
        return ['status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [[
            'id' => 'CAPTURE-123', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '2.00'],
        ]]]]]];
    }

    public function test_paypal_far_zone_amount_and_order_include_shipping(): void
    {
        [$user, $address] = $this->setupCheckout();
        config(['shipping.far_fee' => 35000, 'services.paypal.sandbox_vnd_per_usd' => 23000]);
        $address->update(['province_code' => '1', 'city' => 'Hà Nội', 'province_name' => 'Hà Nội']);
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) {
                $details = $this->completedDetails();
                $details['purchase_units'][0]['payments']['captures'][0]['amount']['value'] = '2.87';
                return Http::response($details, 201);
            }
            return Http::response(['status' => 'APPROVED']);
        });

        $this->postJson('/checkout/quote', ['address_id' => $address->id])
            ->assertOk()->assertJsonPath('shipping_fee', 35000)->assertJsonPath('total', 66000)
            ->assertJsonPath('paypal_sandbox_usd', '2.87');
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders')
            && data_get($request->data(), 'purchase_units.0.amount.value') === '2.87');
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'shipping_fee' => 35000, 'total_price' => 66000]);
    }

    public function test_paypal_rechecks_shipping_fee_before_capture(): void
    {
        [$user, $address] = $this->setupCheckout();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            return Http::response(['status' => 'APPROVED']);
        });
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        config(['shipping.default_fee' => 25000]);
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertUnprocessable()->assertJsonValidationErrors('payment');
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/capture'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_paypal_order_uses_quoted_discount_and_consumes_one_use(): void
    {
        [$user, $address] = $this->setupCheckout();
        $discount = DiscountCode::create([
            'code' => 'PAYPAL', 'type' => 'fixed', 'value' => 23000, 'usage_limit' => 1,
            'starts_at' => now(DiscountCode::TIMEZONE)->subDay(), 'ends_at' => now(DiscountCode::TIMEZONE)->addDay(),
            'active' => true, 'created_by' => $user->id,
        ]);
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) {
                $details = $this->completedDetails();
                $details['purchase_units'][0]['payments']['captures'][0]['amount']['value'] = '1.00';
                return Http::response($details, 201);
            }
            return Http::response(['status' => 'APPROVED']);
        });
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'paypal'])
            ->assertOk()->assertJsonPath('discount_amount', 23000)->assertJsonPath('total', 23000);
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id, 'discount_code' => 'PAYPAL'])
            ->assertOk()->json('attempt_id');
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertOk()->assertJsonPath('success', true);
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(1, $discount->fresh()->used_count);
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'discount_code' => 'PAYPAL', 'discount_amount' => 23000, 'total_price' => 23000]);
    }

    public function test_paypal_rechecks_a_discount_before_capture(): void
    {
        [$user, $address] = $this->setupCheckout();
        $discount = DiscountCode::create([
            'code' => 'PAYPAL', 'type' => 'fixed', 'value' => 23000, 'usage_limit' => 1,
            'starts_at' => now(DiscountCode::TIMEZONE)->subDay(), 'ends_at' => now(DiscountCode::TIMEZONE)->addDay(),
            'active' => true, 'created_by' => $user->id,
        ]);
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            return Http::response(['status' => 'APPROVED']);
        });
        $this->postJson('/checkout/quote', ['address_id' => $address->id, 'discount_code' => 'PAYPAL'])->assertOk();
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id, 'discount_code' => 'PAYPAL'])
            ->assertOk()->json('attempt_id');
        $discount->update(['active' => false]);
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertUnprocessable()->assertJsonValidationErrors('discount_code');
        $this->assertSame(0, $discount->fresh()->used_count);
        $this->assertDatabaseCount('orders', 0);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/capture'));
    }

    public function test_server_capture_and_repeated_request_create_only_one_order(): void
    {
        [$user, $address, $product] = $this->setupCheckout();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test'], 200);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) return Http::response($this->completedDetails(), 201);
            return Http::response(['status' => 'APPROVED'], 200);
        });
        $attemptId = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'created', 'paypal_order_id' => 'ORDER-123']);
        $first = $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertOk()->assertJsonPath('success', true);
        $orderId = PaypalPaymentAttempt::findOrFail($attemptId)->order_id;
        $first->assertJsonPath('redirect_url', route('orders.show', ['id' => $orderId]));
        $this->assertSame('success', session('toastr.type'));
        $this->assertSame($orderId, session('checkout_success_order_id'));
        $this->get(route('orders.show', $orderId))->assertOk()
            ->assertSee('Thanh toán PayPal đã được xác nhận.');
        $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])
            ->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('redirect_url', route('orders.show', ['id' => $orderId]));
        $this->assertSame($orderId, session('checkout_success_order_id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('payments', ['transaction_id' => 'CAPTURE-123', 'status' => 'completed']);
        $this->assertSame(4, $product->fresh()->stock);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/capture')
            && $request->hasHeader('PayPal-Request-Id', PaypalPaymentAttempt::findOrFail($attemptId)->capture_request_id));
    }

    public function test_reserved_order_uses_original_snapshot_when_cart_and_price_change_during_capture(): void
    {
        [$user, $address, $product] = $this->setupCheckout();
        Http::fake(function ($request) use ($user, $product) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) {
                $product->update(['price' => 50000]);
                \App\Models\CartItem::where('user_id', $user->id)->update(['quantity' => 2]);
                return Http::response($this->completedDetails(), 201);
            }
            return Http::response(['status' => 'APPROVED']);
        });
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertOk()->assertJsonPath('success', true);
        $attempt = PaypalPaymentAttempt::findOrFail($id);
        $this->assertSame('completed', $attempt->status);
        $this->assertDatabaseHas('order_items', ['order_id' => $attempt->order_id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 31000]);
        $this->assertDatabaseHas('orders', ['id' => $attempt->order_id, 'total_price' => 46000]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'order']);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_voided_attempt_releases_reservation_once_and_unblocks_checkout(): void
    {
        [$user, $address, $product] = $this->setupCheckout();
        $voided = false;
        Http::fake(function ($request) use (&$voided) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) throw new \Illuminate\Http\Client\ConnectionException('timeout');
            return Http::response($voided ? ['status' => 'VOIDED', 'purchase_units' => [['payments' => []]]] : ['status' => 'APPROVED']);
        });
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertStatus(202);
        $this->assertSame(4, $product->fresh()->stock);
        $voided = true;
        $this->artisan('paypal:reconcile', ['attempt' => $id])->assertSuccessful();
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $id, 'status' => 'failed']);
        $this->assertSame(5, $product->fresh()->stock);
        $this->artisan('paypal:reconcile', ['attempt' => $id])->assertSuccessful();
        $this->assertSame(5, $product->fresh()->stock);
        $this->postJson('/checkout/quote', ['address_id' => $address->id])->assertOk();
        $this->post('/checkout', ['address_id' => $address->id, 'payment_method' => 'cash'])->assertRedirect();
        $this->assertDatabaseHas('payments', ['payment_method' => 'cash', 'status' => 'pending']);
    }

    public function test_incomplete_voided_response_does_not_release_reserved_stock(): void
    {
        [$user, $address, $product] = $this->setupCheckout();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test']);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            return Http::response(['status' => 'VOIDED']);
        });
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $this->postJson('/checkout/paypal', ['attempt_id' => $id])->assertStatus(202)->assertJsonPath('success', false);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $id, 'status' => 'unknown']);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_captured_payment_is_durable_when_order_creation_fails_and_can_be_reconciled_without_session(): void
    {
        [$user, $address, $product] = $this->setupCheckout();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test'], 200);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            return Http::response($this->completedDetails(), 200);
        });
        $attemptId = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        // Simulate a change after capture was initiated but before the local order was written.
        $attempt = PaypalPaymentAttempt::findOrFail($attemptId);
        $attempt->update(['status' => 'capturing']);
        $product->update(['stock' => 0]);
        $this->artisan('paypal:reconcile', ['attempt' => $attemptId])->assertExitCode(0);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'needs_review', 'capture_id' => 'CAPTURE-123']);
        $this->assertDatabaseCount('orders', 0);
        $product->update(['stock' => 5]);
        auth()->forgetGuards();
        $this->artisan('paypal:reconcile', ['attempt' => $attemptId])->assertExitCode(0);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'completed', 'capture_id' => 'CAPTURE-123']);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_other_customer_cannot_capture_an_attempt_and_live_mode_is_disabled(): void
    {
        [$user, $address] = $this->setupCheckout();
        Http::fake(['*' => Http::response(['access_token' => 'test', 'id' => 'ORDER-123'], 200)]);
        $attemptId = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $other = $this->createInventoryCustomer();
        $this->actingAs($other)->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertNotFound();
        config(['services.paypal.mode' => 'live']);
        $this->actingAs($user)->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertStatus(503);
    }

    public function test_timeout_is_marked_unknown_and_reconciled_without_charging_twice(): void
    {
        [$user, $address] = $this->setupCheckout();
        $captureSent = false;
        Http::fake(function ($request) use (&$captureSent) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test'], 200);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            if (str_ends_with($request->url(), '/capture')) {
                $captureSent = true;
                throw new \Illuminate\Http\Client\ConnectionException('timeout after capture');
            }
            return Http::response($captureSent ? $this->completedDetails() : ['status' => 'APPROVED'], 200);
        });
        $attemptId = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertStatus(202)
            ->assertJsonPath('success', false)->assertJsonMissingPath('redirect_url');
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'unknown']);
        $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertStatus(409);
        auth()->forgetGuards();
        $this->artisan('paypal:reconcile', ['attempt' => $attemptId])->assertExitCode(0);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'completed', 'capture_id' => 'CAPTURE-123']);
        $this->assertDatabaseCount('orders', 1);
        Http::assertSentCount(6); // The fake's thrown capture request is not recorded by the HTTP client.
    }

    public function test_live_endpoint_override_is_refused_and_active_lease_prevents_duplicate_worker(): void
    {
        [$user, $address] = $this->setupCheckout();
        config(['services.paypal.base_url' => 'https://api-m.paypal.com']);
        Http::fake(['*' => Http::response(['access_token' => 'test', 'id' => 'ORDER-123'], 200)]);
        $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertStatus(503);
        Http::assertNothingSent();

        config(['services.paypal.base_url' => 'https://api-m.sandbox.paypal.com']);
        $attemptId = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        PaypalPaymentAttempt::findOrFail($attemptId)->update([
            'status' => 'capturing', 'lease_token' => '00000000-0000-4000-8000-000000000001', 'lease_until' => now()->addMinute(),
        ]);
        $this->artisan('paypal:reconcile', ['attempt' => $attemptId])->assertExitCode(0);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $attemptId, 'status' => 'capturing']);
        Http::assertSentCount(2);
    }

    public function test_unresolved_paypal_blocks_cash_and_old_capture_is_not_retried(): void
    {
        [$user, $address] = $this->setupCheckout();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) return Http::response(['access_token' => 'test'], 200);
            if (str_ends_with($request->url(), '/v2/checkout/orders')) return Http::response(['id' => 'ORDER-123'], 201);
            return Http::response(['status' => 'APPROVED'], 200);
        });
        $id = $this->postJson('/checkout/paypal/prepare', ['address_id' => $address->id])->assertOk()->json('attempt_id');
        PaypalPaymentAttempt::findOrFail($id)->update(['status' => 'unknown', 'capture_requested_at' => now()->subHours(2)]);
        $this->post('/checkout', ['address_id' => $address->id, 'payment_method' => 'cash'])->assertSessionHasErrors('payment');
        $this->artisan('paypal:reconcile', ['attempt' => $id])->assertExitCode(0);
        $this->assertDatabaseHas('paypal_payment_attempts', ['id' => $id, 'status' => 'needs_review']);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/capture'));
        $this->assertDatabaseCount('orders', 0);
    }
}
