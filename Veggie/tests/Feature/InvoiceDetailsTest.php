<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class InvoiceDetailsTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_invoice_uses_order_totals_and_saved_shipping_address(): void
    {
        $user = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($user);
        $product = $this->createInventoryProduct();
        $order = Order::create([
            'user_id' => $user->id, 'shipping_address_id' => $address->id,
            'shipping_address_snapshot' => json_encode(['full_name' => 'Người nhận cũ', 'address' => 'Đường cũ', 'city' => 'Hà Nội', 'phone' => '0900000000']),
            'total_price' => 32000, 'shipping_fee' => 15000, 'discount_amount' => 3000, 'status' => 'pending',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 10000]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 32000, 'status' => 'pending']);
        $address->update(['full_name' => 'Người nhận mới']);

        $html = view('admin.email.invoice', ['order' => $order->load(['shippingAddress', 'orderItems.product', 'user', 'payment'])])->render();

        $this->assertStringContainsString('Người nhận cũ', $html);
        $this->assertStringNotContainsString('Người nhận mới', $html);
        foreach (['20.000 VND', '15.000 VND', '3.000 VND', '32.000 VND'] as $amount) {
            $this->assertStringContainsString($amount, $html);
        }
    }
}
