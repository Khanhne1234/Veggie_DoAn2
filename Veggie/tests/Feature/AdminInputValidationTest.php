<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class AdminInputValidationTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function signInAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $role->permissions()->syncWithoutDetaching([
            Permission::firstOrCreate(['name' => 'manage_products'])->id,
        ]);
        $admin = User::create([
            'name' => 'Admin User', 'email' => 'admin@example.test', 'password' => 'unused',
            'status' => 'active', 'role_id' => $role->id,
        ]);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    public function test_product_update_rejects_negative_fractional_and_missing_stock_without_changing_product(): void
    {
        $this->signInAdmin();
        $product = $this->createInventoryProduct(5);
        $payload = [
            'id' => $product->id, 'name' => 'Updated product', 'category_id' => $product->category_id,
            'description' => 'Updated description', 'price' => 10000, 'stock' => 5, 'unit' => 'kg',
        ];

        foreach ([-5, '1.5', null, '2147483648'] as $invalid) {
            $this->postJson(route('admin.product.update'), [...$payload, 'stock' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('stock');
            $this->assertSame(5, $product->fresh()->stock);
            $this->assertNotSame('Updated product', $product->fresh()->name);
        }

        $this->postJson(route('admin.product.update'), [...$payload, 'stock' => 0])
            ->assertOk()->assertJsonPath('success', true);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame('Updated product', $product->fresh()->name);
    }

    public function test_profile_email_requires_valid_unique_address_but_allows_own_address(): void
    {
        $admin = $this->signInAdmin();
        $other = $this->createInventoryCustomer();
        $payload = [
            'type' => 'profile', 'name' => 'Updated Admin', 'email' => $admin->email,
            'phone' => '0123456789', 'address' => '123 Test Street',
        ];

        $this->postJson(route('admin.profile.update'), [...$payload, 'email' => 'not-an-email'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Email không đúng định dạng.');
        $this->postJson(route('admin.profile.update'), [...$payload, 'email' => $other->email])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Email đã được sử dụng bởi tài khoản khác.');
        $this->assertSame('admin@example.test', $admin->fresh()->email);
        $this->assertSame('Admin User', $admin->fresh()->name);

        $this->postJson(route('admin.profile.update'), $payload)
            ->assertOk()->assertJsonPath('status', true);
        $this->assertSame('admin@example.test', $admin->fresh()->email);
        $this->assertSame('Updated Admin', $admin->fresh()->name);
    }
}
