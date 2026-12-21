<?php

namespace Tests\Feature;

use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class WishlistLiveTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_live_wishlist_only_returns_current_customers_updated_products(): void
    {
        $customer = $this->createInventoryCustomer();
        $other = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct(3, 10000);
        $otherProduct = $this->createInventoryProduct(5, 20000);
        Wishlist::create(['user_id' => $customer->id, 'product_id' => $product->id]);
        Wishlist::create(['user_id' => $other->id, 'product_id' => $otherProduct->id]);
        $product->update(['name' => 'Tên đã đổi', 'price' => 12000, 'stock' => 0]);

        $this->actingAs($customer)->getJson(route('wishlist.live'))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $product->id)
            ->assertJsonPath('items.0.name', 'Tên đã đổi')->assertJsonPath('items.0.price', 12000)
            ->assertJsonPath('items.0.available', false);
        $this->actingAs($other)->getJson(route('wishlist.live'))
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $otherProduct->id);
    }

    public function test_live_wishlist_requires_login_and_reflects_add_remove(): void
    {
        $customer = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct();
        $this->get(route('wishlist.live'))->assertRedirect(route('login'));
        $this->actingAs($customer)->postJson(route('wishlist.add'), ['product_id' => $product->id])->assertOk();
        $this->getJson(route('wishlist.live'))->assertJsonCount(1, 'items');
        $this->postJson(route('wishlist.remove'), ['product_id' => $product->id])->assertOk();
        $this->getJson(route('wishlist.live'))->assertJsonCount(0, 'items');
    }
}
