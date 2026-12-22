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
