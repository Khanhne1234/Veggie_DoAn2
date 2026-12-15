<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertSame('canceled', $order->fresh()->status);
    }

    public function test_admin_can_cancel_processing_order_once_but_not_completed_order(): void
    {
        [$order, $product] = $this->orderFor($this->createInventoryCustomer());
        $order->update(['status' => 'processing']);
        $admin = $this->adminWithOrderPermission();

        $this->actingAs($admin, 'admin')->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertOk();
        $this->postJson(route('admin.order.cancel'), ['id' => $order->id])->assertStatus(409);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('canceled', $order->fresh()->status);

        [$completed, $otherProduct] = $this->orderFor($this->createInventoryCustomer());
        $completed->update(['status' => 'completed']);
        $this->postJson(route('admin.order.cancel'), ['id' => $completed->id])->assertStatus(409);
        $this->assertSame(3, $otherProduct->fresh()->stock);
    }
}
