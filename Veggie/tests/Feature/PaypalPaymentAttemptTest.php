<?php

namespace Tests\Feature;

use App\Models\PaypalPaymentAttempt;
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
            'shipping.default_fee' => 15000, 'shipping.city_fees' => []]);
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
        $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertOk()->assertJsonPath('success', true);
        $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('payments', ['transaction_id' => 'CAPTURE-123', 'status' => 'completed']);
        $this->assertSame(4, $product->fresh()->stock);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/capture')
            && $request->hasHeader('PayPal-Request-Id', PaypalPaymentAttempt::findOrFail($attemptId)->capture_request_id));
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
        $this->postJson('/checkout/paypal', ['attempt_id' => $attemptId])->assertStatus(202)->assertJsonPath('success', false);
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
