<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_search_finds_matching_products(): void
    {
        $product = $this->createInventoryProduct();

        $this->get('/search?keyword='.urlencode('cà chua'))
            ->assertOk()->assertSee($product->name);
    }

    public function test_live_search_preserves_keyword_and_page_when_matching_products_change(): void
    {
        $products = collect();
        for ($i = 0; $i < 14; $i++) {
            $products->push($this->createInventoryProduct());
        }
        $url = '/search/live?'.http_build_query(['keyword' => 'Cà chua', 'page' => 2]);
        $this->get($url)->assertOk()->assertViewHas('keyword', 'Cà chua')
            ->assertViewHas('products', fn ($items) => $items->currentPage() === 2 && $items->count() === 2)
            ->assertSee($products[13]->name);

        $products[13]->update(['name' => 'Rau khác']);
        $this->get($url)->assertOk()
            ->assertViewHas('products', fn ($items) => $items->currentPage() === 2 && $items->count() === 1)
            ->assertDontSee('Cà chua 14');

        $this->createInventoryProduct();
        $this->get($url)->assertOk()
            ->assertViewHas('products', fn ($items) => $items->currentPage() === 2 && $items->count() === 2);
    }

    public function test_search_rejects_non_string_or_overlong_keyword_without_server_error(): void
    {
        $this->getJson('/search?keyword%5B%5D=test')
            ->assertUnprocessable()->assertJsonValidationErrors('keyword');
        $this->getJson('/search?keyword='.str_repeat('a', 256))
            ->assertUnprocessable()->assertJsonValidationErrors('keyword');
    }

    public function test_empty_search_returns_to_the_form(): void
    {
        $this->from('/products')->get('/search?keyword=')
            ->assertRedirect('/products');
    }
}
