<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\SectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SectionSeeder::class);
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
    }

    public function test_create_product_with_photos(): void
    {
        $cat = Category::create(['name' => 'Платья']);
        $section = Section::where('slug', 'preorder')->first();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Платье Тест',
                'category_id' => $cat->id,
                'section_id' => $section->id,
                'price' => 1500,
                'sizes' => 'S, M',
                'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Product::where('name', 'Платье Тест')->firstOrFail();
        $this->assertSame($section->id, $p->section_id);
        $this->assertCount(2, $p->images);
        $this->assertNotEmpty($p->slug);

        // remove one photo on edit
        Livewire::test(EditProduct::class, ['record' => $p->id])
            ->fillForm(['photos' => [$p->images[1]->path]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([$p->images[1]->path], $p->fresh()->images->pluck('path')->all());
    }

    public function test_create_order_in_admin_recalculates_total(): void
    {
        $p = Product::create(['name' => 'Сумка', 'price' => 200, 'category_id' => Category::create(['name' => 'Сумки'])->id]);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'status' => OrderStatus::New->value,
                'customer_name' => 'Анна',
                'customer_phone' => '+99365123456',
                'items' => [['product_id' => $p->id, 'product_name' => 'Сумка', 'price' => 200, 'quantity' => 3]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $o = Order::firstOrFail();
        $this->assertEquals(600, (float) $o->total);
        $this->assertNotEmpty($o->number);
    }
}
