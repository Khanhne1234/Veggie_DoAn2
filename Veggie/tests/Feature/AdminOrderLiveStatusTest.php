<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class AdminOrderLiveStatusTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function admin(bool $allowed): User
    {
        $role = Role::firstOrCreate(['name' => $allowed ? 'admin' : 'staff']);
        if ($allowed) {
            $permission = Permission::firstOrCreate(['name' => 'manage_orders']);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        return User::create(['name' => 'Admin', 'email' => ($allowed ? 'admin' : 'staff').'@example.test',
            'password' => 'test', 'status' => 'active', 'role_id' => $role->id]);
    }

    public function test_only_authorized_admin_can_read_live_order_status(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 10000, 'status' => 'pending']);

        $this->actingAs($this->admin(false), 'admin')->getJson(route('admin.orders.live-status'))->assertForbidden();
        $this->actingAs($this->admin(true), 'admin')->getJson(route('admin.orders.live-status'))
            ->assertOk()->assertJsonPath('orders.0.id', $order->id)->assertJsonPath('orders.0.status', 'pending')
            ->assertHeader('Cache-Control', 'no-store, private');
        $order->update(['status' => 'processing']);
        $this->getJson(route('admin.orders.live-status'))->assertJsonPath('orders.0.status', 'processing');
    }

    public function test_order_pages_render_live_update_targets_and_preserve_new_order_modal_data(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 10000, 'status' => 'pending']);
        $this->actingAs($this->admin(true), 'admin');
        $this->get(route('admin.orders.index'))->assertOk()->assertSee('data-order-id="'.$order->id.'"', false)
            ->assertSee('orderItemsModal-'.$order->id, false)->assertSee('live-orders.js');
        $this->get(route('admin.order_detail', $order->id))->assertOk()
            ->assertSee('data-live-order-id="'.$order->id.'"', false)->assertSee('data-live-cash-form', false);
    }
}
