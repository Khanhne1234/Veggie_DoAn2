<?php

namespace Tests\Feature;

use App\Models\ShippingAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class CheckoutAddressReturnTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['locations.version' => 'v2']);
        Http::fake([
            '*/api/v2/p/' => Http::response([['code' => 1, 'name' => 'Hà Nội']]),
            '*/api/v2/p/1?*' => Http::response(['wards' => [['code' => 10, 'name' => 'Phường A']]]),
        ]);
    }

    public function test_address_created_from_checkout_returns_to_checkout_and_is_selected(): void
    {
        $customer = $this->createInventoryCustomer();
        $this->putInventoryCart($this->createInventoryProduct(), 1, $customer);
        $this->createInventoryAddress($customer);

        $this->actingAs($customer)
            ->get(route('account', ['return_to' => 'checkout']))
            ->assertOk()
            ->assertSee('name="return_to" value="checkout"', false)
            ->assertSee('id="liton_tab_addresses"', false);

        $response = $this->postJson(route('account.address.add'), [
            'full_name' => 'Nguyen Van A',
            'phone' => '0900000000',
            'address' => '123 Duong A',
            'location_version' => 'v2', 'province_code' => '1', 'ward_code' => '10',
            'return_to' => 'checkout',
        ])->assertOk()->assertJsonPath('success', true);

        $address = ShippingAddress::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $response->assertJsonPath('address.id', $address->id)
            ->assertJsonPath('address.full_name', 'Nguyen Van A')
            ->assertJsonPath('address.city', 'Hà Nội');
        $this->assertSame(route('checkout', ['address_id' => $address->id]), $response->json('redirect_url'));

        $this->get($response->json('redirect_url'))
            ->assertOk()
            ->assertViewHas('defaultAddress', fn ($selected) => $selected->id === $address->id);
    }

    public function test_address_created_from_account_does_not_redirect_to_checkout(): void
    {
        $customer = $this->createInventoryCustomer();

        $this->actingAs($customer)
            ->postJson(route('account.address.add'), [
                'full_name' => 'Nguyen Van B',
                'phone' => '0900000001',
                'address' => '456 Duong B',
                'location_version' => 'v2', 'province_code' => '1', 'ward_code' => '10',
            ])
            ->assertOk()
            ->assertJsonPath('redirect_url', null);
    }

    public function test_checkout_prompts_customer_to_confirm_legacy_address(): void
    {
        $customer = $this->createInventoryCustomer();
        $legacy = $this->createInventoryAddress($customer);
        $legacy->update(['location_version' => null, 'province_code' => null, 'ward_code' => null]);
        $this->putInventoryCart($this->createInventoryProduct(), 1, $customer);
        $structured = ShippingAddress::create([
            'user_id' => $customer->id,
            'full_name' => 'Nguyen Van A',
            'phone' => '0900000000',
            'address' => '123 Duong A, Phường A',
            'city' => 'Hà Nội',
            'location_version' => 'v2',
            'province_code' => '1',
            'ward_code' => '10',
            'street_address' => '123 Duong A',
            'default' => false,
        ]);

        $legacyResponse = $this->actingAs($customer)->get(route('checkout'))
            ->assertOk()
            ->assertSee('data-needs-review="1"', false)
            ->assertSee('data-needs-review="0"', false)
            ->assertSee(route('account', ['return_to' => 'checkout', 'edit_address_id' => $legacy->id]))
            ->assertSee('Địa chỉ này chưa có đầy đủ mã địa phương. Vui lòng');
        $this->assertDoesNotMatchRegularExpression('/id="legacy-address-notice"[^>]*\shidden\s*>/', $legacyResponse->getContent());

        $structuredResponse = $this->get(route('checkout', ['address_id' => $structured->id]))->assertOk();
        $this->assertMatchesRegularExpression('/id="legacy-address-notice"[^>]*\shidden\s*>/', $structuredResponse->getContent());
    }
}
