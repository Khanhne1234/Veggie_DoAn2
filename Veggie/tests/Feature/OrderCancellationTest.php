<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use App\Services\PaypalRefundService;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class OrderCancellationTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function orderFor(User $customer): array
    {
        $address = $this->createInventoryAddress($customer);
        $product = $this->createInventoryProduct(3);
        $order = Order::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 20000,
            'status' => 'pending',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 10000]);

        return [$order, $product];
    }

    private function adminWithOrderPermission(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $permission = Permission::firstOrCreate(['name' => 'manage_orders']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        return User::create(['name' => 'Admin', 'email' => 'admin-orders@example.test', 'password' => 'unused', 'status' => 'active', 'role_id' => $role->id]);
    }

    public function test_customer_can_cancel_once_and_other_user_cannot_cancel(): void
    {
        $customer = $this->createInventoryCustomer();
        $other = $this->createInventoryCustomer();
        [$order, $product] = $this->orderFor($customer);

        $this->actingAs($other)->post(route('orders.cancel', $order->id))->assertNotFound();
        $this->assertSame(3, $product->fresh()->stock);
        $this->actingAs($customer)->post(route('orders.cancel', $order->id))->assertRedirect();
        $this->post(route('orders.cancel', $order->id))->assertNotFound();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_admin_cannot_cancel_twice_or_confirm_cancelled_order(): void
    {
        [$order, $product] = $this->orderFor($this->createInventoryCustomer());
        $admin = $this->adminWithOrderPermission();

        $this->actingAs($admin, 'admin')->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertOk();
        $this->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertStatus(409);
        $this->postJson(route('admin.order.confirm'), ['id' => $order->id])->assertStatus(409);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_admin_can_cancel_processing_order_once_but_not_completed_order(): void
    {
        [$order, $product] = $this->orderFor($this->createInventoryCustomer());
        $order->update(['status' => 'processing']);
        $admin = $this->adminWithOrderPermission();

        $this->actingAs($admin, 'admin')->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertOk();
        $this->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertStatus(409);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);

        [$completed, $otherProduct] = $this->orderFor($this->createInventoryCustomer());
        $completed->update(['status' => 'completed']);
        $this->postJson(route('admin.order.cancel'), ['id' => $completed->id])->assertStatus(409);
        $this->assertSame(3, $otherProduct->fresh()->stock);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        [$order] = $this->orderFor($this->createInventoryCustomer());
        $this->actingAs($this->createInventoryCustomer())->get(route('orders.show', $order->id))->assertNotFound();
    }

    public function test_paypal_cancellation_refunds_once_and_restores_stock(): void
    {
        $customer = $this->createInventoryCustomer();
        [$order, $product] = $this->orderFor($customer);
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com', 'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'secret']);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/payments/captures/CAPTURE123/refund' => Http::response(['id' => 'REFUND123', 'status' => 'COMPLETED', 'amount' => ['value' => '0.87', 'currency_code' => 'USD']], 201),
        ]);

        $this->actingAs($customer)->post(route('orders.cancel', $order->id))->assertRedirect();
        $this->post(route('orders.cancel', $order->id))->assertNotFound();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('completed', $payment->refund->status);
        $this->assertSame('0.87', $payment->refund->amount);
        $this->assertSame('USD', $payment->refund->currency);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/refund') && $request->hasHeader('PayPal-Request-Id', $payment->refund->request_id));
    }

    public function test_timeout_is_unknown_and_retry_reuses_idempotency_key(): void
    {
        $customer = $this->createInventoryCustomer();
        [$order, $product] = $this->orderFor($customer);
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com', 'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'secret']);
        $retry = false;
        Http::fake(function ($request) use (&$retry) {
            if (str_ends_with($request->url(), '/token')) {
                return Http::response(['access_token' => 'token']);
            }
            if ($retry) {
                return Http::response(['id' => 'REFUND123', 'status' => 'COMPLETED', 'amount' => ['value' => '0.87', 'currency_code' => 'USD']]);
            }
            throw new ConnectionException('timeout');
        });
        $this->actingAs($customer)->post(route('orders.cancel', $order->id))->assertRedirect();
        $refund = $payment->refund;
        $this->assertSame('unknown', $refund->status);
        $this->assertSame(5, $product->fresh()->stock);
        $key = $refund->request_id;

        $retry = true;
        app(PaypalRefundService::class)->process($refund->id);
        $this->assertSame('completed', $refund->fresh()->status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/refund') && $request->hasHeader('PayPal-Request-Id', $key));
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_pending_refund_is_checked_without_another_refund_post(): void
    {
        [$order] = $this->orderFor($this->createInventoryCustomer());
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        $refund = PaymentRefund::create(['payment_id' => $payment->id, 'capture_id' => 'CAPTURE123', 'request_id' => (string) \Illuminate\Support\Str::uuid(), 'requested_by_type' => 'admin', 'status' => 'pending', 'paypal_refund_id' => 'REFUND123']);
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com', 'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'secret']);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/payments/refunds/REFUND123' => Http::response(['id' => 'REFUND123', 'status' => 'COMPLETED', 'amount' => ['value' => '0.87', 'currency_code' => 'USD']]),
        ]);
        app(PaypalRefundService::class)->process($refund->id);
        $this->assertSame('completed', $refund->fresh()->status);
        Http::assertSent(fn ($request) => $request->method() === 'GET' && str_ends_with($request->url(), '/refunds/REFUND123'));
        Http::assertSentCount(2);
    }

    public function test_live_mode_never_sends_a_refund(): void
    {
        $customer = $this->createInventoryCustomer();
        [$order] = $this->orderFor($customer);
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        config(['services.paypal.mode' => 'live', 'services.paypal.base_url' => 'https://api-m.paypal.com']);
        Http::fake();
        $this->actingAs($customer)->post(route('orders.cancel', $order->id))->assertRedirect();
        $this->assertSame('failed', $payment->refund->status);
        Http::assertNothingSent();
    }

    public function test_auth_failure_after_unknown_attempt_preserves_uncertainty_and_old_attempt_is_not_resent(): void
    {
        [$order] = $this->orderFor($this->createInventoryCustomer());
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        $refund = PaymentRefund::create(['payment_id' => $payment->id, 'capture_id' => 'CAPTURE123', 'request_id' => (string) \Illuminate\Support\Str::uuid(), 'requested_by_type' => 'admin', 'status' => 'unknown', 'first_submitted_at' => now()]);
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com', 'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'secret']);
        Http::fake(['*/v1/oauth2/token' => Http::response([], 401)]);
        app(PaypalRefundService::class)->process($refund->id);
        $this->assertSame('unknown', $refund->fresh()->status);
        $refund->update(['status' => 'failed', 'first_submitted_at' => now()->subDays(31)]);
        app(PaypalRefundService::class)->process($refund->id);
        $this->assertSame('unknown', $refund->fresh()->status);
        Http::assertSentCount(1);
    }

    public function test_reconcile_command_checks_stale_pending_refunds_only(): void
    {
        [$order] = $this->orderFor($this->createInventoryCustomer());
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'transaction_id' => 'CAPTURE123', 'amount' => 20000, 'status' => 'completed']);
        $refund = PaymentRefund::create(['payment_id' => $payment->id, 'capture_id' => 'CAPTURE123', 'request_id' => (string) \Illuminate\Support\Str::uuid(), 'requested_by_type' => 'admin', 'status' => 'pending', 'paypal_refund_id' => 'REFUND123']);
        \Illuminate\Support\Facades\DB::table('payment_refunds')->where('id', $refund->id)->update(['updated_at' => now()->subMinutes(3)]);
        config(['services.paypal.mode' => 'sandbox', 'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com', 'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'secret']);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/payments/refunds/REFUND123' => Http::response(['id' => 'REFUND123', 'status' => 'COMPLETED', 'amount' => ['value' => '0.87', 'currency_code' => 'USD']]),
        ]);
        $this->artisan('paypal:reconcile-refunds')->assertSuccessful();
        $this->assertSame('completed', $refund->fresh()->status);
        Http::assertSentCount(2);
    }
}
