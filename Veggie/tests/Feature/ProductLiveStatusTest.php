<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class ProductLiveStatusTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_public_live_product_data_reflects_price_stock_and_availability(): void
    {
        $product = $this->createInventoryProduct(3, 10000);
        $product->update(['name' => 'Tên mới', 'price' => 12500, 'stock' => 2, 'status' => 'out_of_stock']);

        $this->getJson(route('products.live', ['ids' => [$product->id]]))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.name', 'Tên mới')
            ->assertJsonPath('products.0.price', 12500)
            ->assertJsonPath('products.0.stock', 2)
            ->assertJsonPath('products.0.available', false)
            ->assertJsonMissingPath('products.0.description');
    }

    public function test_product_list_and_detail_include_live_update_markers(): void
    {
        $product = $this->createInventoryProduct();
        $this->get(route('products.index'))->assertOk()->assertSee('data-live-product="'.$product->id.'"', false);
        $this->get(route('product.detail', $product->slug))->assertOk()->assertSee('data-live-stock', false);
    }
}
