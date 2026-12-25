<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class AdminLiveFragmentsTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function adminWithPermissions(array $permissions): User
    {
        $role = Role::firstOrCreate(['name' => 'staff']);
        foreach ($permissions as $name) {
            $role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['name' => $name])->id]);
        }
        return User::create(['name' => 'Admin', 'email' => 'staff@example.test', 'password' => 'test', 'status' => 'active', 'role_id' => $role->id]);
    }

    public function test_navigation_poll_preserves_flash_and_requires_admin(): void
    {
        $this->getJson(route('admin.live.navigation'))->assertRedirect();
        $admin = $this->adminWithPermissions(['manage_orders']);
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = \App\Models\Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        $this->actingAs($admin, 'admin')->post(route('admin.orders.cash.confirm', $order->id))->assertRedirect()
            ->assertSessionHas('toastr.type', 'warning');
        $this->getJson(route('admin.live.navigation'))->assertOk()
            ->assertJsonPath('content', null)->assertJsonStructure(['navigation'])->assertSessionHas('toastr.type', 'warning');
        $this->getJson(route('admin.live.navigation'))->assertOk()->assertSessionHas('toastr.type', 'warning');
        $fragment = $this->getJson(route('admin.live.orders', ['ids' => [$order->id]]))->assertOk()
            ->assertSessionHas('toastr.type', 'warning');
        $this->assertStringContainsString('data-order-id="'.$order->id.'"', $fragment->json('content'));
        $this->assertStringContainsString('orderItemsModal-'.$order->id, $fragment->json('content'));
        $this->get(route('admin.order_detail', $order->id))->assertOk()
            ->assertSee('Không thể xác nhận thu tiền cho đơn hàng này.');
    }

    public function test_fragments_follow_the_same_permissions_as_the_lists(): void
    {
        $admin = $this->adminWithPermissions(['manage_products', 'manage_categories', 'manage_users', 'manage_discounts']);
        $this->actingAs($admin, 'admin');
        $this->createInventoryProduct();
        foreach (['products', 'categories', 'users', 'discounts', 'notifications'] as $page) {
            $response = $this->getJson(route('admin.live.'.$page))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
            $this->assertIsString($response->json('content'));
            $this->assertStringContainsString('data-admin-live-', $response->json('content'));
        }
        $admin->role->permissions()->detach();
        $admin->unsetRelation('role');
        $this->actingAs($admin, 'admin');
        $this->getJson(route('admin.live.products'))->assertForbidden();
        $this->getJson(route('admin.live.users'))->assertForbidden();
        $this->getJson(route('admin.live.orders', ['ids' => [1]]))->assertForbidden();
    }

    public function test_dashboard_fragment_updates_after_a_new_order_and_keeps_revenue_period(): void
    {
        $this->getJson(route('admin.live.dashboard'))->assertRedirect();
        $this->actingAs($this->adminWithPermissions([]), 'admin');
        $before = $this->getJson(route('admin.live.dashboard', ['revenue_period' => 'day']))->assertOk();
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = \App\Models\Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        $after = $this->getJson(route('admin.live.dashboard', ['revenue_period' => 'day']))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString('#DH'.$order->id, $before->json('content'));
        $this->assertStringContainsString('#DH'.$order->id, $after->json('content'));
        $this->assertStringContainsString('<option value="day" selected>', $after->json('content'));
        $this->assertStringContainsString('data-admin-live-region="dashboard"', $after->json('content'));
        $order->update(['status' => 'cancelled']);
        $cancelled = $this->getJson(route('admin.live.dashboard', ['revenue_period' => 'day']))->assertOk();
        $this->assertStringContainsString('Đã hủy', $cancelled->json('content'));
    }

    public function test_orders_fragment_only_contains_requested_orders_and_limits_ids(): void
    {
        $this->actingAs($this->adminWithPermissions(['manage_orders']), 'admin');
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $first = \App\Models\Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        $second = \App\Models\Order::create(['user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending']);
        $response = $this->getJson(route('admin.live.orders', ['ids' => [$first->id]]))->assertOk();
        $this->assertStringContainsString('data-order-id="'.$first->id.'"', $response->json('content'));
        $this->assertStringNotContainsString('data-order-id="'.$second->id.'"', $response->json('content'));
        $this->getJson(route('admin.live.orders', ['ids' => range(1, 101)]))->assertUnprocessable();
    }
}
