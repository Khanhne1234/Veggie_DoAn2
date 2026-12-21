<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class LocationAddressTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_current_address_is_validated_and_names_are_resolved_on_server(): void
    {
        config(['locations.version' => 'v2']);
        Http::fake([
            '*/api/v2/p/' => Http::response([['code' => 1, 'name' => 'Hà Nội']]),
            '*/api/v2/p/1?*' => Http::response(['wards' => [['code' => 10, 'name' => 'Phường A']]]),
        ]);
        $customer = $this->createInventoryCustomer();
        $this->actingAs($customer)->postJson('/account/addresses', [
            'full_name' => 'Nguyen Van A', 'phone' => '0900000000', 'address' => '123 Đường A',
            'location_version' => 'v2', 'province_code' => '1', 'ward_code' => '10',
            'city' => 'Giả mạo',
        ])->assertOk();

        $this->assertDatabaseHas('shipping_addresses', [
            'user_id' => $customer->id, 'city' => 'Hà Nội', 'province_name' => 'Hà Nội',
            'ward_name' => 'Phường A', 'street_address' => '123 Đường A', 'address' => '123 Đường A, Phường A',
        ]);
    }

    public function test_legacy_three_level_address_rejects_invalid_parent_child_combinations(): void
    {
        config(['locations.version' => 'v1']);
        Http::fake([
            '*/api/v1/p/' => Http::response([['code' => 1, 'name' => 'Hà Nội']]),
            '*/api/v1/p/1?*' => Http::response(['districts' => [['code' => 2, 'name' => 'Quận A']]]),
            '*/api/v1/d/2?*' => Http::response(['wards' => [['code' => 3, 'name' => 'Phường A']]]),
        ]);
        $customer = $this->createInventoryCustomer();
        $payload = ['full_name' => 'Nguyen Van A', 'phone' => '0900000000', 'address' => '123 Đường A',
            'location_version' => 'v1', 'province_code' => '1', 'district_code' => '2', 'ward_code' => '999'];
        $this->actingAs($customer)->postJson('/account/addresses', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('ward_code');
        $payload['ward_code'] = '3';
        $this->postJson('/account/addresses', $payload)->assertOk();
        $this->assertDatabaseHas('shipping_addresses', [
            'user_id' => $customer->id, 'district_name' => 'Quận A',
            'address' => '123 Đường A, Phường A, Quận A',
        ]);
    }

    public function test_missing_structured_location_fields_cannot_bypass_validation(): void
    {
        $customer = $this->createInventoryCustomer();
        $this->actingAs($customer)->postJson('/account/addresses', [
            'full_name' => 'A', 'phone' => '0900000000', 'address' => '123', 'city' => 'Hà Nội',
        ])->assertUnprocessable()->assertJsonValidationErrors(['location_version', 'province_code', 'ward_code']);
        $this->assertDatabaseCount('shipping_addresses', 0);
    }

    public function test_directory_failure_does_not_save_address(): void
    {
        config(['locations.version' => 'v2']);
        Http::fake(['*' => Http::response([], 503)]);
        $customer = $this->createInventoryCustomer();
        $this->actingAs($customer)->postJson('/account/addresses', [
            'full_name' => 'A', 'phone' => '0900000000', 'address' => '123',
            'location_version' => 'v2', 'province_code' => '1', 'ward_code' => '10',
        ])->assertStatus(503);
        $this->assertDatabaseCount('shipping_addresses', 0);
    }

    public function test_updating_old_address_preserves_existing_order_snapshot_and_checks_owner(): void
    {
        config(['locations.version' => 'v2']);
        Http::fake([
            '*/api/v2/p/' => Http::response([['code' => 1, 'name' => 'Hà Nội']]),
            '*/api/v2/p/1?*' => Http::response(['wards' => [['code' => 10, 'name' => 'Phường A']]]),
        ]);
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $previous = $address->only(['full_name', 'phone', 'address', 'city']);
        $order = Order::create([
            'user_id' => $customer->id, 'shipping_address_id' => $address->id,
            'total_price' => 10000, 'status' => 'pending',
        ]);
        $payload = ['full_name' => 'Nguyen Van A', 'phone' => '0900000000', 'address' => '123 Đường A',
            'location_version' => 'v2', 'province_code' => '1', 'ward_code' => '10'];
        $other = $this->createInventoryCustomer();
        $this->actingAs($other)->putJson('/account/addresses/' . $address->id . '/details', $payload)->assertNotFound();
        $this->actingAs($customer)->putJson('/account/addresses/' . $address->id . '/details', $payload)->assertOk();
        $this->assertSame($previous, json_decode($order->fresh()->shipping_address_snapshot, true));
        $this->assertSame('123 Đường A, Phường A', $address->fresh()->address);
    }

    public function test_address_referenced_by_order_cannot_be_deleted(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        $order = Order::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 10000,
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->deleteJson('/account/addresses/' . $address->id, [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422);

        $this->assertDatabaseHas('shipping_addresses', ['id' => $address->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_address_reserved_for_unresolved_paypal_cannot_be_deleted(): void
    {
        $customer = $this->createInventoryCustomer();
        $address = $this->createInventoryAddress($customer);
        \App\Models\PaypalPaymentAttempt::create([
            'user_id' => $customer->id, 'address_id' => $address->id,
            'capture_request_id' => (string) \Illuminate\Support\Str::uuid(),
            'quote_fingerprint' => str_repeat('a', 64), 'amount_vnd' => 10000,
            'amount_usd' => '0.43', 'status' => 'unknown',
            'reservation_snapshot' => ['items' => []],
        ]);

        $this->actingAs($customer)
            ->deleteJson('/account/addresses/'.$address->id, [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422);
        $this->assertDatabaseHas('shipping_addresses', ['id' => $address->id]);
    }
}

