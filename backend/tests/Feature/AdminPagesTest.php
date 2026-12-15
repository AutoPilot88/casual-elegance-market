<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\TelegramRecipient;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DemoSeeder::class, \Database\Seeders\PageSeeder::class]);
        $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_all_admin_pages_render(): void
    {
        $pages = [
            '/admin',
            '/admin/stats/orders',
            '/admin/stats/visits',
            '/admin/categories', '/admin/categories/create', '/admin/categories/'.Category::first()->id.'/edit',
            '/admin/categories?parent='.Category::has('children')->first()->id,
            '/admin/categories/create?parent='.Category::first()->id,
            '/admin/telegram-recipients', '/admin/telegram-recipients/create',
            '/admin/text-pages', '/admin/text-pages/'.\App\Models\Page::first()->id.'/edit',
            '/admin/telegram-recipients/'.TelegramRecipient::create(['name' => 'A', 'chat_id' => '42'])->id.'/edit',
            '/admin/products', '/admin/products/create', '/admin/products/'.Product::first()->id.'/edit',
            '/admin/sections', '/admin/sections/create', '/admin/sections/'.Section::first()->id.'/edit',
            '/admin/contacts', '/admin/contacts/create', '/admin/contacts/'.Contact::first()->id.'/edit',
            '/admin/orders', '/admin/orders/create', '/admin/orders/'.Order::first()->id.'/edit',
        ];
        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }
    }
}
