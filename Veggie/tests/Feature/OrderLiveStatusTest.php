<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRefund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class OrderLiveStatusTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_owner_can_read_changes_to_order_and_refund_status(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id, 'payment_method' => 'paypal',
            'amount' => 10000, 'status' => 'completed', 'transaction_id' => 'CAPTURE123',
        ]);

        $this->actingAs($customer)->getJson(route('orders.status', $order->id))
            ->assertOk()->assertJsonPath('status', 'pending')
            ->assertJsonPath('payment_method', 'paypal')->assertJsonPath('payment_status', 'completed')
            ->assertJsonPath('refund_status', null)->assertHeader('Cache-Control', 'no-store, private');

        $order->update(['status' => 'processing']);
        $this->getJson(route('orders.status', $order->id))->assertOk()->assertJsonPath('status', 'processing');

        $order->update(['status' => 'cancelled']);
        PaymentRefund::create([
            'payment_id' => $payment->id, 'capture_id' => 'CAPTURE123',
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'requested_by_type' => 'admin', 'status' => 'pending',
        ]);
        $this->getJson(route('orders.status', $order->id))->assertOk()
            ->assertJsonPath('status', 'cancelled')->assertJsonPath('refund_status', 'pending');
    }

    public function test_other_customer_cannot_read_order_status(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        $this->actingAs($this->createInventoryCustomer())
            ->getJson(route('orders.status', $order->id))->assertNotFound();
    }

    public function test_guest_cannot_read_order_status(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        $this->getJson(route('orders.status', $order->id))->assertRedirect(route('login'));
    }

    public function test_account_order_status_list_contains_only_current_customers_orders(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        $other = $this->createInventoryCustomer();
        $otherAddress = $this->createInventoryAddress($other);
        $otherOrder = Order::create([
            'user_id' => $other->id, 'shipping_address_id' => $otherAddress->id,
            'total_price' => 20000, 'status' => 'processing',
        ]);

        $this->actingAs($customer)->getJson(route('account.orders.statuses'))
            ->assertOk()->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.id', $order->id)
            ->assertJsonPath('orders.0.status', 'pending')
            ->assertJsonPath('orders.0.date', $order->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y'))
            ->assertJsonPath('orders.0.total', '10.000 VNĐ')
            ->assertJsonPath('orders.0.detail_url', route('orders.show', $order->id))
            ->assertJsonMissing(['id' => $otherOrder->id])
            ->assertHeader('Cache-Control', 'no-store, private');

        $order->update(['status' => 'processing']);
        $this->getJson(route('account.orders.statuses'))->assertJsonPath('orders.0.status', 'processing');
        $newOrder = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 35000, 'status' => 'pending',
        ]);
        $this->getJson(route('account.orders.statuses'))->assertJsonCount(2, 'orders')
            ->assertJsonPath('orders.0.id', $newOrder->id)
            ->assertJsonPath('orders.0.total', '35.000 VNĐ');
        $this->get(route('account'))->assertOk()
            ->assertSee('data-order-status-id="'.$order->id.'"', false)
            ->assertSee('data-order-row-id="'.$order->id.'"', false)
            ->assertSee('account-order-status.js', false);
    }
}
