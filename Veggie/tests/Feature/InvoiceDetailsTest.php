<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class InvoiceDetailsTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_order_dates_display_vietnam_time_without_modifying_utc_storage(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'shipping_fee' => 15000, 'status' => 'pending',
        ]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 10000, 'status' => 'pending']);

        $role = Role::firstOrCreate(['name' => 'admin']);
        $permission = Permission::firstOrCreate(['name' => 'manage_orders']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin-time@example.test', 'password' => 'test',
            'status' => 'active', 'role_id' => $role->id,
        ]);

        foreach ([
            ['2026-12-27 05:18:37', '27/12/2026 12:18:37', '27/12/2026 12:18', '27/12/2026'],
            ['2026-12-27 18:00:00', '28/12/2026 01:00:00', '28/12/2026 01:00', '28/12/2026'],
        ] as [$utc, $adminDate, $emailDate, $customerDate]) {
            DB::table('orders')->where('id', $order->id)->update(['created_at' => $utc]);
            $order = $order->fresh()->load(['shippingAddress', 'orderItems.product', 'user', 'payment']);

            $this->actingAs($admin, 'admin')->get(route('admin.order_detail', $order->id))
                ->assertOk()->assertSee($adminDate);
            $this->get(route('admin.dashboard'))->assertOk()->assertSee($emailDate);
            $dashboard = $this->getJson(route('admin.live.dashboard'))->assertOk();
            $this->assertStringContainsString($emailDate, $dashboard->json('content'));
            $html = view('admin.email.invoice', ['order' => $order])->render();
            $this->assertStringContainsString($emailDate, $html);
            $this->assertSame($utc, $order->created_at->format('Y-m-d H:i:s'));

            $this->actingAs($customer, 'web')->get(route('orders.show', $order->id))
                ->assertOk()->assertSee($customerDate);
            $this->get(route('account'))->assertOk()->assertSee($customerDate);
            $this->getJson(route('account.orders.statuses'))->assertOk()
                ->assertJsonPath('orders.0.date', $customerDate);
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'created_at' => $utc]);
        }
    }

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
