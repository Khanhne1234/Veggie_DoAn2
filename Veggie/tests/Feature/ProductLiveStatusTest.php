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
        $product->images()->create(['image' => 'upload/products/moi.webp']);

        $this->getJson(route('products.live', ['ids' => [$product->id]]))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.name', 'Tên mới')
            ->assertJsonPath('products.0.price', 12500)
            ->assertJsonPath('products.0.stock', 2)
            ->assertJsonPath('products.0.available', false)
            ->assertJsonPath('products.0.image_url', asset('storage/upload/products/moi.webp'))
            ->assertJsonMissingPath('products.0.description');
    }

    public function test_product_list_and_detail_include_live_update_markers(): void
    {
        $product = $this->createInventoryProduct();
        $this->get(route('products.index'))->assertOk()->assertSee('data-live-product="'.$product->id.'"', false);
        $this->get(route('product.detail', $product->slug))->assertOk()->assertSee('data-live-stock', false);
        $this->get(route('home'))->assertOk()->assertSee('data-live-product="'.$product->id.'"', false);
    }

    public function test_product_detail_poll_includes_changed_description_category_unit_and_images(): void
    {
        $product = $this->createInventoryProduct();
        $product->update(['description' => 'Mô tả mới', 'unit' => 'hộp']);
        $product->images()->create(['image' => 'upload/products/test.webp']);

        $this->getJson(route('products.live', ['ids' => [$product->id], 'review_product' => $product->id]))
            ->assertOk()
            ->assertJsonPath('detail.description', 'Mô tả mới')
            ->assertJsonPath('detail.category', $product->category->name)
            ->assertJsonPath('detail.unit', 'hộp')
            ->assertJsonPath('detail.images.0', asset('storage/upload/products/test.webp'));
    }

    public function test_stock_is_next_to_the_name_and_keeps_a_separate_live_update_target(): void
    {
        $product = $this->createInventoryProduct(89);
        $this->createInventoryProduct(0);

        foreach ([route('products.index'), route('search', ['keyword' => 'Cà chua']), route('product.detail', $product->slug)] as $url) {
            $response = $this->get($url)->assertOk();
            $document = new \DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $headings = $xpath->query('//h2[.//*[@data-live-name] and .//*[@data-live-stock]] | //h3[.//*[@data-live-name] and .//*[@data-live-stock]]');
            $this->assertGreaterThan(0, $headings->length);
            $headingTexts = [];
            foreach ($headings as $heading) {
                $this->assertSame(0, $xpath->query('.//*[@data-live-name]//*[@data-live-stock]', $heading)->length);
                $headingTexts[] = $heading->textContent;
            }
            $this->assertStringContainsString('(Còn 89)', implode(' ', $headingTexts));
        }
        $this->assertStringContainsString('(Hết hàng)', implode(' ', $headingTexts));
    }
}
