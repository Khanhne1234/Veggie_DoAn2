<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class PollingFlashTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_customer_polling_does_not_consume_the_next_page_notice(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        Route::middleware('web')->get('/test-customer-flash', fn () => redirect()->route('account')
            ->with('toastr', ['type' => 'success', 'message' => 'Customer notice']));

        $this->actingAs($customer)->get('/test-customer-flash')->assertRedirect(route('account'))->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('cart.mini'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('products.live', ['ids' => [1]]))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('products.live'))->assertUnprocessable()->assertSessionHas('toastr.message', 'Customer notice');
        $this->get(route('products.live-list'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('products.filter-live'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('products.categories-live'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->get(route('search.live', ['keyword' => 'test']))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('checkout.discount-offers'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('account.orders.statuses'))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->getJson(route('orders.status', $order->id))->assertOk()->assertSessionHas('toastr.message', 'Customer notice');
        $this->get(route('account'))->assertOk()->assertSee('Customer notice');
        $this->get(route('account'))->assertOk()->assertDontSee('Customer notice');
    }

    public function test_admin_polling_does_not_consume_the_next_page_notice(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $permissions = collect(['manage_orders', 'manage_contacts'])->map(
            fn ($name) => Permission::firstOrCreate(['name' => $name])->id
        );
        $role->permissions()->syncWithoutDetaching($permissions);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'poll-admin@example.test', 'password' => 'unused',
            'status' => 'active', 'role_id' => $role->id,
        ]);
        Route::middleware('web')->get('/test-admin-flash', fn () => redirect()->route('admin.dashboard')
            ->with('toastr', ['type' => 'success', 'message' => 'Admin notice']));

        $this->actingAs($admin, 'admin')->get('/test-admin-flash')->assertRedirect(route('admin.dashboard'))->assertSessionHas('toastr.message', 'Admin notice');
        $this->getJson(route('admin.live-update'))->assertOk()->assertSessionHas('toastr.message', 'Admin notice');
        $this->getJson(route('admin.orders.live-status'))->assertOk()->assertSessionHas('toastr.message', 'Admin notice');
        $this->getJson(route('admin.contacts.live'))->assertOk()->assertSessionHas('toastr.message', 'Admin notice');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Admin notice');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Admin notice');
    }
}
