<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock): Product
    {
        $category = Category::query()->create(['name' => 'Rau củ', 'slug' => 'rau-cu']);

        return Product::query()->create([
            'name' => 'Cà chua',
            'slug' => 'ca-chua',
            'category_id' => $category->id,
            'description' => 'Cà chua tươi',
            'price' => 25000,
            'stock' => $stock,
            'status' => 'in_stock',
            'unit' => 'kg',
        ]);
    }

    public function test_guest_cannot_add_more_than_the_cumulative_stock(): void
    {
        $product = $this->product(3);

        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('quantity', 2);

        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 2])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'stock_exceeded')
            ->assertJsonPath('stock', 3)
            ->assertJsonPath('cart_quantity', 2)
            ->assertJsonPath('can_checkout', true);

        $this->assertSame(2, session('cart')[$product->id]['quantity']);
    }

    public function test_guest_quantity_must_be_a_positive_integer(): void
    {
        $product = $this->product(3);

        foreach (['1.5', '0', '-1', 'not-a-number'] as $quantity) {
            $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => $quantity])
                ->assertUnprocessable()
                ->assertJsonPath('code', 'invalid_quantity');
            $this->assertArrayNotHasKey($product->id, session('cart', []));
        }
    }

    public function test_existing_cart_quantity_is_preserved_when_stock_drops(): void
    {
        $product = $this->product(3);

        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 3])->assertOk();
        $product->update(['stock' => 1]);

        $this->postJson('/cart/update', ['product_id' => $product->id, 'quantity' => 3])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'stock_exceeded')
            ->assertJsonPath('cart_quantity', 3)
            ->assertJsonPath('can_checkout', false);

        $this->assertSame(3, session('cart')[$product->id]['quantity']);
    }

    public function test_sold_out_item_stays_in_cart_and_disables_quantity_controls(): void
    {
        $product = $this->product(1);
        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $product->update(['stock' => 0]);

        $this->get('/cart')
            ->assertOk()
            ->assertSee('Hết hàng')
            ->assertSee('cart-item-out-of-stock', false)
            ->assertSee('disabled', false)
            ->assertSee('data-cart-checkout-blocked="1"', false);
    }

    public function test_product_marked_out_of_stock_cannot_be_added_even_if_quantity_is_positive(): void
    {
        $product = $this->product(5);
        $product->update(['status' => 'out_of_stock']);

        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])
            ->assertUnprocessable()->assertJsonPath('code', 'out_of_stock');
    }

    public function test_live_cart_returns_current_price_stock_and_blocks_checkout_without_caching(): void
    {
        $product = $this->product(5);
        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $product->update(['price' => 45000, 'status' => 'out_of_stock']);

        $response = $this->getJson(route('cart.mini'))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('cart_count', 2)->assertJsonPath('can_checkout', false)
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.name', 'Cà chua')
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.price', 45000)
            ->assertJsonPath('items.0.subtotal', 90000)
            ->assertJsonPath('items.0.stock', 5)
            ->assertJsonPath('items.0.available', false);
        $this->assertStringContainsString('45.000 VNĐ', $response->json('cart_html'));
        $this->assertStringContainsString('Hết hàng', $response->json('cart_html'));
        $this->assertStringContainsString('Hết hàng', $response->json('mini_cart_html'));

        $this->postJson('/cart/remove-cart', ['product_id' => $product->id])->assertOk();
        $this->getJson(route('cart.mini'))->assertJsonPath('cart_count', 0)
            ->assertJsonPath('can_checkout', false)->assertExactJsonStructure([
                'status', 'html', 'cart_count', 'items', 'total', 'grandTotal',
                'can_checkout', 'has_stock_issues', 'cart_html', 'mini_cart_html',
            ])->assertJsonPath('items', []);
    }
}
