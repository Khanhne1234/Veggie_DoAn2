<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsInventoryFixtures;
use Tests\TestCase;

class ChatFallbackTest extends TestCase
{
    use RefreshDatabase, BuildsInventoryFixtures;

    private Product $salmon;

    private Product $mackerel;

    private Product $tomato;

    private Product $carrot;

    private Product $outOfStockTuna;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep these tests deterministic and exercise the local product fallback.
        config()->set('services.gemini.api_key', '');
        Cache::flush();

        $fish = Category::query()->create([
            'name' => 'Cá tươi',
            'slug' => 'ca-tuoi',
        ]);

        $vegetables = Category::query()->create([
            'name' => 'Rau củ',
            'slug' => 'rau-cu',
        ]);

        $this->salmon = $this->createProduct($fish, [
            'name' => 'Cá hồi Na Uy',
            'slug' => 'ca-hoi-na-uy',
            'price' => 180000,
            'stock' => 8,
        ]);

        $this->mackerel = $this->createProduct($fish, [
            'name' => 'Cá thu tươi',
            'slug' => 'ca-thu-tuoi',
            'price' => 95000,
            'stock' => 5,
        ]);

        $this->tomato = $this->createProduct($vegetables, [
            'name' => 'Cà chua hữu cơ',
            'slug' => 'ca-chua-huu-co',
            'price' => 18000,
            'stock' => 12,
        ]);

        $this->carrot = $this->createProduct($vegetables, [
            'name' => 'Cà rốt Đà Lạt',
            'slug' => 'ca-rot-da-lat',
            'price' => 22000,
            'stock' => 9,
        ]);

        $this->outOfStockTuna = $this->createProduct($fish, [
            'name' => 'Cá ngừ đại dương',
            'slug' => 'ca-ngu-dai-duong',
            'price' => 210000,
            'stock' => 0,
            'status' => 'out_of_stock',
        ]);
    }

    #[DataProvider('fishQueries')]
    public function test_fish_queries_only_return_in_stock_fish(string $query): void
    {
        $reply = $this->sendChatMessage($query);

        $this->assertStringContainsString($this->salmon->name, $reply);
        $this->assertStringContainsString($this->mackerel->name, $reply);
        $this->assertStringNotContainsString($this->tomato->name, $reply);
        $this->assertStringNotContainsString($this->carrot->name, $reply);
        $this->assertStringNotContainsString($this->outOfStockTuna->name, $reply);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fishQueries(): array
    {
        return [
            'accented Vietnamese' => ['Cho tôi thông tin các loại cá'],
            'unaccented Vietnamese' => ['Cho toi thong tin cac loai ca'],
        ];
    }

    #[DataProvider('thankYouMessages')]
    public function test_standalone_thanks_get_a_polite_local_reply(string $message): void
    {
        Http::fake();
        $response = $this->postJson(route('chat.send'), ['message' => $message]);

        $response->assertOk()
            ->assertJsonPath('reply_source', 'local')
            ->assertJsonPath('degraded', false);
        $this->assertStringContainsString('Không có gì', $response->json('bot_message.message'));
        Http::assertNothingSent();
    }

    public static function thankYouMessages(): array
    {
        return [
            'accented' => ['cảm ơn nhé'],
            'bare thanks' => ['cảm ơn'],
            'unaccented' => ['cam on shop nhieu'],
            'polite' => ['Dạ, cảm ơn bạn rất nhiều!'],
            'english' => ['Thank you!'],
        ];
    }

    public function test_thanks_with_a_product_question_still_answers_the_question(): void
    {
        $reply = $this->sendChatMessage('Cảm ơn, cho tôi thông tin cá hồi');

        $this->assertStringContainsString($this->salmon->name, $reply);
    }

    public function test_unknown_question_does_not_claim_maintenance_or_a_fictitious_hotline(): void
    {
        $reply = $this->sendChatMessage('Bạn có thể tư vấn thực đơn tuần này không?');

        $this->assertStringContainsString('chưa hiểu rõ', $reply);
        $this->assertStringNotContainsString('bảo trì', $reply);
        $this->assertStringNotContainsString('1900-VEGGIE', $reply);
    }

    public function test_greeting_with_product_question_still_answers_the_question(): void
    {
        $reply = $this->sendChatMessage('Chào, giá cá hồi bao nhiêu?');

        $this->assertStringContainsString($this->salmon->name, $reply);
    }

    public function test_standalone_greeting_gets_a_greeting(): void
    {
        $this->assertStringContainsString('Xin chào', $this->sendChatMessage('Xin chào!'));
    }

    public function test_delivery_information_does_not_promise_unconfigured_policy(): void
    {
        $reply = $this->sendChatMessage('Phí giao hàng đơn hàng là bao nhiêu?');

        $this->assertStringContainsString('địa chỉ', $reply);
        $this->assertStringNotContainsString('300.000', $reply);
        $this->assertStringNotContainsString('2 giờ', $reply);
    }

    public function test_order_status_question_does_not_pretend_to_track_it(): void
    {
        $reply = $this->sendChatMessage('Đơn hàng của tôi giao hàng đến đâu rồi?');

        $this->assertStringContainsString('chưa thể tra cứu', $reply);
    }

    public function test_order_instructions_choose_payment_before_placing_order(): void
    {
        $reply = $this->sendChatMessage('Cách đặt hàng như thế nào?');

        $this->assertStringContainsString('chọn phương thức thanh toán', $reply);
        $this->assertLessThan(strpos($reply, 'bấm nút đặt hàng'), strpos($reply, 'chọn phương thức thanh toán'));
    }

    public function test_suggested_questions_receive_local_answers_and_are_saved_in_history(): void
    {
        $fruit = Category::create(['name' => 'Trái cây', 'slug' => 'trai-cay']);
        $this->createProduct($fruit, ['name' => 'Táo xanh', 'slug' => 'tao-xanh', 'price' => 30000, 'stock' => 4]);
        config()->set('services.gemini.api_key', 'test-api-key');
        Http::fake();

        $questions = [
            'Shop có những loại rau củ quả nào?' => $this->tomato->name,
            'Shop có những loại trái cây nào?' => 'Táo xanh',
            'Cách đặt hàng như thế nào?' => 'thêm sản phẩm vào giỏ',
            'Phí giao hàng tính như thế nào?' => 'bước thanh toán',
            'Có những phương thức thanh toán nào?' => 'PayPal Sandbox',
            'Đơn hàng của tôi đang ở đâu?' => 'chưa thể tra cứu trạng thái',
            'Cách sử dụng mã giảm giá như thế nào?' => 'nhập mã rồi nhấn Áp dụng',
        ];

        foreach ($questions as $question => $expected) {
            $response = $this->postJson(route('chat.send'), ['message' => $question])
                ->assertOk()->assertJsonPath('reply_source', 'local')
                ->assertJsonPath('user_message.message', $question);
            $this->assertStringContainsString($expected, $response->json('bot_message.message'));
        }

        $this->getJson(route('chat.history'))->assertOk()->assertJsonCount(14, 'messages');
        Http::assertNothingSent();
    }

    public function test_suggested_category_without_matching_products_has_a_local_response(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');
        Http::fake();
        $this->postJson(route('chat.send'), ['message' => 'Shop có những loại trái cây nào?'])
            ->assertOk()->assertJsonPath('reply_source', 'local')
            ->assertJsonPath('bot_message.message', 'Mình chưa tìm thấy sản phẩm phù hợp hiện còn hàng. Bạn có thể xem danh sách sản phẩm hoặc hỏi tên sản phẩm cụ thể nhé!');
        Http::assertNothingSent();
    }

    public function test_suggestions_are_available_on_both_client_layouts(): void
    {
        foreach ([route('home'), route('products.index')] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame(7, substr_count($response->getContent(), 'data-chat-suggestion='));
            $response->assertDontSee('Câu hỏi gợi ý')->assertSee('Cách sử dụng mã giảm giá như thế nào?');
            $document = new \DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $this->assertSame(7, $xpath->query('//*[@id="chat-messages"]//*[@id="chat-suggestions"]//button')->length);
        }
    }

    public function test_authenticated_customer_suggested_question_uses_own_chat_history(): void
    {
        $customer = $this->createInventoryCustomer();
        $question = 'Cách đặt hàng như thế nào?';

        $this->actingAs($customer)->postJson(route('chat.send'), ['message' => $question])
            ->assertOk()->assertJsonPath('reply_source', 'local');
        $this->getJson(route('chat.history'))->assertOk()
            ->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.message', $question);
        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $customer->id, 'sender' => 'user', 'message' => $question,
        ]);
    }

    public function test_tomato_query_returns_tomato_without_fish_results(): void
    {
        $reply = $this->sendChatMessage('Tôi muốn mua cà chua hữu cơ');

        $this->assertStringContainsString($this->tomato->name, $reply);
        $this->assertStringNotContainsString($this->salmon->name, $reply);
        $this->assertStringNotContainsString($this->mackerel->name, $reply);
        $this->assertStringNotContainsString($this->outOfStockTuna->name, $reply);
    }

    public function test_out_of_stock_match_is_excluded_without_unrelated_substitutions(): void
    {
        $reply = $this->sendChatMessage('Cho tôi mua cá ngừ đại dương');

        $this->assertStringNotContainsString($this->outOfStockTuna->name, $reply);
        $this->assertStringNotContainsString($this->salmon->name, $reply);
        $this->assertStringNotContainsString($this->mackerel->name, $reply);
        $this->assertStringNotContainsString($this->tomato->name, $reply);
        $this->assertStringNotContainsString($this->carrot->name, $reply);
    }

    public function test_gemini_forbidden_response_uses_the_same_relevant_fallback(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Forbidden'],
            ], 403),
        ]);

        $reply = $this->sendChatMessage('Cá hồi có lợi ích dinh dưỡng gì?');

        $this->assertStringContainsString($this->salmon->name, $reply);
        $this->assertStringNotContainsString($this->mackerel->name, $reply);
        $this->assertStringNotContainsString($this->tomato->name, $reply);
        $this->assertStringNotContainsString($this->carrot->name, $reply);
        Http::assertSentCount(1);
    }

    public function test_gemini_receives_only_relevant_product_context(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Cá hồi là nguồn đạm tốt.']],
                    ],
                ]],
            ]),
        ]);

        $reply = $this->sendChatMessage('Cá hồi có lợi ích dinh dưỡng gì?');

        $this->assertSame('Cá hồi là nguồn đạm tốt.', $reply);
        Http::assertSent(function ($request) {
            $context = (string) data_get($request->data(), 'system_instruction.parts.0.text');

            return str_contains($context, $this->salmon->name)
                && ! str_contains($context, $this->mackerel->name)
                && ! str_contains($context, $this->tomato->name)
                && ! str_contains($context, $this->carrot->name);
        });
    }

    public function test_guest_history_uses_server_session_instead_of_client_token(): void
    {
        $clientToken = 'guest_'.str_repeat('Z', 40);

        $this->postJson(route('chat.send'), [
            'message' => 'Xin chào',
            'guest_token' => $clientToken,
        ])->assertOk();

        $storedMessage = ChatMessage::query()
            ->where('sender', 'user')
            ->latest('id')
            ->firstOrFail();

        $this->assertNotSame($clientToken, $storedMessage->guest_token);
        $this->assertMatchesRegularExpression('/^guest_[A-Za-z0-9]{40}$/', $storedMessage->guest_token);

        $this->getJson(route('chat.history', ['guest_token' => $clientToken]))
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.message', 'Xin chào');
    }

    /**
     * @param  array{name: string, slug: string, price: int, stock: int, status?: string}  $attributes
     */
    private function createProduct(Category $category, array $attributes): Product
    {
        return Product::query()->create([
            ...$attributes,
            'category_id' => $category->id,
            'description' => null,
            'status' => $attributes['status'] ?? 'in_stock',
            'unit' => 'kg',
        ]);
    }

    private function sendChatMessage(string $message): string
    {
        $response = $this->postJson(route('chat.send'), [
            'message' => $message,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user_message.message', $message)
            ->assertJsonPath('bot_message.sender', 'bot');

        return (string) $response->json('bot_message.message');
    }
}
