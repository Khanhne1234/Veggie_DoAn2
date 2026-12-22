<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDiscountValidationTest extends TestCase
{
    use RefreshDatabase;

    private function signInAdmin(): void
    {
        $role = Role::firstOrCreate(['name' => 'staff']);
        $role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['name' => 'manage_discounts'])->id]);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'discount-admin@example.test', 'password' => 'unused',
            'status' => 'active', 'role_id' => $role->id,
        ]);
        $this->actingAs($admin, 'admin');
    }

    private function validDiscount(): array
    {
        return [
            'code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'usage_limit' => 2,
            'starts_at' => '2026-12-22T10:00', 'ends_at' => '2026-12-24T10:00',
        ];
    }

    public function test_invalid_discount_values_return_specific_vietnamese_messages(): void
    {
        $this->signInAdmin();
        $payload = $this->validDiscount();

        $this->postJson(route('admin.discounts.store'), [...$payload, 'value' => 110])
            ->assertUnprocessable()->assertJsonPath('errors.value.0', 'Giá trị giảm theo phần trăm không được vượt quá 100%.');
        $this->postJson(route('admin.discounts.store'), [...$payload, 'ends_at' => '2026-12-22T09:00'])
            ->assertUnprocessable()->assertJsonPath('errors.ends_at.0', 'Thời gian kết thúc phải sau thời gian bắt đầu.');
        $this->postJson(route('admin.discounts.store'), [...$payload, 'code' => 'sai ma'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Mã giảm giá chỉ được chứa chữ cái, chữ số, dấu gạch dưới và dấu gạch ngang.');
        $this->postJson(route('admin.discounts.store'), [...$payload, 'code' => ['SAVE10']])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Mã giảm giá phải là chuỗi ký tự.');
        $this->assertDatabaseCount('discount_codes', 0);

        $this->post(route('admin.discounts.store'), $payload)->assertRedirect(route('admin.discounts.index'));
        $this->postJson(route('admin.discounts.store'), [...$payload, 'code' => ' save10 '])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Mã giảm giá này đã tồn tại.');
        $this->assertDatabaseCount('discount_codes', 1);
    }
}
