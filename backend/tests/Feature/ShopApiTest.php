<?php

namespace Tests\Feature;

use App\Jobs\SendOrderToTelegram;
use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_catalog_endpoints(): void
    {
        $this->getJson('/api/shop/config')->assertOk()->assertJsonPath('sections.0.slug', 'in-stock');
        $this->getJson('/api/shop/home')->assertOk()->assertJsonStructure(['categories' => [['children']], 'sections' => [['products']]]);
        $catalog = $this->getJson('/api/shop/catalog')->assertOk()->json('data');
        $this->assertLessThanOrEqual(20, count($catalog[0]['products']));

        $parent = Category::whereNull('parent_id')->whereHas('children')->first();
        $res = $this->getJson('/api/shop/categories/'.$parent->slug)->assertOk();
        $this->assertGreaterThan(0, $res->json('meta.total')); // includes subcategory products
        $this->getJson('/api/shop/categories/'.$parent->slug.'?section=preorder')->assertOk();

        $p = Product::first();
        $this->getJson('/api/shop/products/'.$p->slug)->assertOk()
            ->assertJsonPath('data.id', $p->id)->assertJsonStructure(['data' => ['images', 'breadcrumbs', 'section'], 'related']);
        $this->getJson('/api/shop/products?ids='.$p->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shop/contacts')->assertOk()->assertJsonPath('data.0.url', 'tel:+99365000000');
    }

    public function test_inactive_product_is_hidden(): void
    {
        $p = Product::first();
        $p->update(['is_active' => false]);
        $this->getJson('/api/shop/products/'.$p->slug)->assertNotFound();
    }

    public function test_order_uses_server_prices_and_queues_telegram(): void
    {
        Queue::fake();
        [$a, $b] = Product::take(2)->get();

        $res = $this->postJson('/api/shop/orders', [
            'name' => 'Мария',
            'phone' => '+993 65 123456',
            'items' => [
                ['product_id' => $a->id, 'quantity' => 2],
                ['product_id' => $b->id, 'quantity' => 1],
                ['product_id' => $a->id, 'quantity' => 1], // duplicates are merged
            ],
        ])->assertCreated();

        $order = Order::with('items')->find($res->json('data.id'));
        $this->assertEquals($a->price * 3 + $b->price, (float) $order->total);
        $this->assertCount(2, $order->items);
        Queue::assertPushed(SendOrderToTelegram::class);
    }

    public function test_order_validation(): void
    {
        $this->postJson('/api/shop/orders', ['name' => '', 'phone' => 'abc', 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'phone', 'items']);

        $p = Product::first();
        $p->update(['is_active' => false]);
        $this->postJson('/api/shop/orders', ['name' => 'Ок', 'phone' => '+99365123456', 'items' => [['product_id' => $p->id, 'quantity' => 1]]])
            ->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_telegram_job_sends_message(): void
    {
        config(['shop.telegram.token' => 'T', 'shop.telegram.chat_ids' => ['1']]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $order = Order::create(['customer_name' => 'Иван <b>', 'customer_phone' => '+99361000000']);
        $order->items()->create(['product_name' => 'Тест', 'price' => 10, 'quantity' => 2]);
        $order->recalculateTotal();

        (new SendOrderToTelegram($order->id))->handle(app(\App\Services\Telegram::class));

        Http::assertSent(fn ($r) => str_contains($r['text'], 'Иван &lt;b&gt;') && str_contains($r['text'], '20.00'));
        $this->assertNotNull($order->fresh()->telegram_sent_at);
    }

    public function test_events_are_stored(): void
    {
        $before = AnalyticsEvent::count();
        $p = Product::first();
        $this->postJson('/api/shop/events', [
            'visitor_id' => 'v1', 'session_id' => 's1',
            'events' => [
                ['type' => 'page_view', 'path' => '/', 'utm_source' => 'instagram'],
                ['type' => 'product_view', 'product_id' => $p->id],
                ['type' => 'hack', 'path' => '/'],
            ],
        ], ['User-Agent' => 'Mozilla/5.0 (iPhone; Mobile)'])->assertNoContent();

        $this->assertSame($before + 2, AnalyticsEvent::count());
        $this->assertSame('mobile', AnalyticsEvent::latest('id')->first()->device);
    }
}
