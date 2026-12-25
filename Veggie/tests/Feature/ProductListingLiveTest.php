<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Category;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class ProductListingLiveTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_categories_live_reports_created_renamed_and_deleted_categories(): void
    {
        $category = Category::create(['name' => 'Rau', 'slug' => 'rau']);
        $this->getJson('/products/categories-live')->assertOk()->assertJsonFragment(['id' => $category->id, 'name' => 'Rau']);
        $category->update(['name' => 'Rau sạch']);
        $this->getJson('/products/categories-live')->assertOk()->assertJsonFragment(['id' => $category->id, 'name' => 'Rau sạch']);
        $category->delete();
        $this->getJson('/products/categories-live')->assertOk()->assertJsonMissing(['id' => $category->id]);
    }

    public function test_unfiltered_live_listing_preserves_nine_products_and_current_page(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->createInventoryProduct(5, 400000);
        }

        $this->get('/products/live-list')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 9 && $products->currentPage() === 1);
        $this->get('/products/live-list?page=2')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 3 && $products->currentPage() === 2);
    }

    public function test_filtered_live_listing_uses_price_sort_and_page_after_a_price_change(): void
    {
        $products = collect();
        for ($i = 1; $i <= 8; $i++) {
            $products->push($this->createInventoryProduct(5, $i * 10000));
        }
        $query = '?min_price=0&max_price=100000&sort_by=price_low_high&page=2';
        $html = $this->getJson('/products/filter-live'.$query)->assertOk()->json('products');
        $this->assertStringContainsString($products[7]->name, $html);

        $products[7]->update(['price' => 5000]);
        $html = $this->getJson('/products/filter-live'.$query)->assertOk()->json('products');
        $this->assertStringNotContainsString($products[7]->name, $html);
        $this->assertStringContainsString($products[6]->name, $html);
    }
}
