<?php

namespace Tests\Feature;

use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class WishlistLiveTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    public function test_product_detail_and_related_wishlist_buttons_send_real_add_requests(): void
    {
        $product = $this->createInventoryProduct();
        $related = $this->createInventoryProduct();
        $response = $this->get(route('product.detail', $product->slug))->assertOk();

        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $main = $xpath->query('//div[contains(@class, "shop-details-info")]//a[@title="Yêu thích"]');
        $relatedLinks = $xpath->query('//div[contains(@class, "ltn__related-product-slider-one-active")]//a[@title="Yêu thích"]');
        $this->assertSame(1, $main->length);
        $this->assertSame(1, $relatedLinks->length);
        foreach ([[$main->item(0), $product], [$relatedLinks->item(0), $related]] as [$link, $item]) {
            $this->assertContains('add-to-wishlist', preg_split('/\s+/', $link->getAttribute('class')));
            $this->assertSame((string) $item->id, $link->getAttribute('data-id'));
            $this->assertFalse($link->hasAttribute('data-bs-toggle'), 'Không được báo thành công trước khi lưu.');
        }
    }

    public function test_homepage_wishlist_button_does_not_report_success_before_saving(): void
    {
        $product = $this->createInventoryProduct();
        $response = $this->get(route('home'))->assertOk();
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $links = $xpath->query('//a[@title="Yêu thích" and @data-id="'.$product->id.'"]');
        $this->assertGreaterThan(0, $links->length);
        foreach ($links as $link) {
            $this->assertContains('add-to-wishlist', preg_split('/\s+/', $link->getAttribute('class')));
            $this->assertFalse($link->hasAttribute('data-bs-toggle'));
        }
    }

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
