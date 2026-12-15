<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\TelegramRecipient;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResetShopDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([DemoSeeder::class, \Database\Seeders\PageSeeder::class]);
        User::factory()->create();
        TelegramRecipient::create(['name' => 'A', 'chat_id' => '1']);
    }

    public function test_reset_requires_confirmation(): void
    {
        $this->artisan('shop:reset')->expectsConfirmation('Удалить эти данные безвозвратно?', 'no')->assertFailed();
        $this->assertGreaterThan(0, Product::count());
    }

    public function test_reset_wipes_shop_data_and_keeps_admins(): void
    {
        $this->assertNotEmpty(Storage::disk('public')->allFiles('products'));

        $this->artisan('shop:reset', ['--force' => true])->assertSuccessful();

        foreach ([Product::class, Category::class, Contact::class, Order::class, AnalyticsEvent::class] as $model) {
            $this->assertSame(0, $model::count(), $model);
        }
        $this->assertEmpty(Storage::disk('public')->allFiles('products'));
        $this->assertSame(1, User::count());
        $this->assertSame(1, TelegramRecipient::count());
        $this->assertSame(2, Section::count());
        $this->assertSame(2, \App\Models\Page::count());

        // numbering starts over
        $this->assertStringEndsWith('0001', Order::create(['customer_name' => 'A', 'customer_phone' => '+99361000000'])->number);
    }

    public function test_keep_catalog(): void
    {
        $products = Product::count();
        $this->artisan('shop:reset', ['--force' => true, '--keep-catalog' => true])->assertSuccessful();
        $this->assertSame($products, Product::count());
        $this->assertSame(0, Order::count());
    }
}
