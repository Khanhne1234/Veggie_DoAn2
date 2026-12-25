<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class ReviewEligibilityTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private function purchase(User $user, Product $product, string $status): void
    {
        $address = $this->createInventoryAddress($user);
        $order = Order::create([
            'user_id' => $user->id, 'shipping_address_id' => $address->id,
            'total_price' => $product->price, 'status' => $status,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'quantity' => 1, 'price' => $product->price,
        ]);
    }

    public function test_customer_must_have_a_completed_purchase_of_that_product(): void
    {
        $customer = $this->createInventoryCustomer();
        $other = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct();
        $otherProduct = $this->createInventoryProduct();
        foreach (['pending', 'processing', 'cancelled'] as $status) {
            $this->purchase($customer, $product, $status);
        }
        $this->purchase($other, $product, 'completed');
        $this->purchase($customer, $otherProduct, 'completed');

        $this->actingAs($customer)->get('/product/'.$product->slug)->assertOk()
            ->assertDontSee('id="review-form"', false);
        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => 'Tốt'])
            ->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_completed_purchase_can_be_reviewed_once_and_form_disappears(): void
    {
        $customer = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct();
        $this->purchase($customer, $product, 'completed');

        $this->actingAs($customer)->get('/product/'.$product->slug)->assertOk()
            ->assertSee('id="review-form"', false)->assertSee('maxlength="255"', false);
        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => 'Rất tốt'])
            ->assertCreated();
        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 4, 'comment' => 'Lần hai'])
            ->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $this->get('/product/'.$product->slug)->assertOk()->assertDontSee('id="review-form"', false);
        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame('Rất tốt', Review::sole()->comment);
    }

    public function test_review_comment_limit_matches_the_database_column(): void
    {
        $customer = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct();
        $this->purchase($customer, $product, 'completed');
        $this->actingAs($customer);

        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => str_repeat('ơ', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => str_repeat('ơ', 255)])
            ->assertCreated();
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_guest_cannot_submit_a_review(): void
    {
        $product = $this->createInventoryProduct();
        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => 'Tốt'])
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_live_reviews_update_and_the_form_tracks_the_current_customers_eligibility(): void
    {
        $customer = $this->createInventoryCustomer();
        $other = $this->createInventoryCustomer();
        $product = $this->createInventoryProduct();
        $url = route('products.live', ['ids' => [$product->id], 'review_product' => $product->id]);

        $this->actingAs($customer)->getJson($url)->assertOk()->assertJsonPath('review.state', 'waiting');
        $this->purchase($customer, $product, 'completed');
        $response = $this->getJson($url)->assertOk()->assertJsonPath('review.state', 'allowed');
        $this->assertStringContainsString('id="review-form"', $response->json('review.form'));

        $this->postJson('/review', ['product_id' => $product->id, 'rating' => 5, 'comment' => 'Rất tốt'])->assertCreated();
        $response = $this->getJson($url)->assertOk()->assertJsonPath('review.state', 'reviewed');
        $this->assertStringContainsString('Rất tốt', $response->json('review.list'));
        $this->assertStringContainsString('1 Đánh giá', $response->json('review.rating'));
        $this->actingAs($other)->getJson($url)->assertOk()->assertJsonPath('review.state', 'waiting');
    }
}
