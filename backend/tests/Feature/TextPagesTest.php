<?php

namespace Tests\Feature;

use App\Filament\Resources\TextPages\Pages\EditTextPage;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TextPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_agreement_is_seeded_and_served(): void
    {
        $this->seed(PageSeeder::class);

        $this->getJson('/api/shop/pages/agreement')->assertOk()
            ->assertJsonPath('data.title', 'Пользовательское соглашение')
            ->assertJsonPath('data.updated_at', now()->toDateString())
            ->assertJsonPath('data.body', fn ($body) => str_contains($body, 'Статистика посещений'));
        $this->getJson('/api/shop/pages/nope')->assertNotFound();
    }

    public function test_privacy_policy_is_seeded_and_served(): void
    {
        $this->seed(PageSeeder::class);

        $this->getJson('/api/shop/pages/privacy')->assertOk()
            ->assertJsonPath('data.title', 'Политика конфиденциальности')
            ->assertJsonPath('data.body', fn ($body) => str_contains($body, 'Какие данные мы получаем'));
    }

    public function test_seeder_keeps_edited_text(): void
    {
        $this->seed(PageSeeder::class);
        Page::where('slug', 'agreement')->update(['body' => '<p>Своё</p>']);
        $this->seed(PageSeeder::class);
        $this->assertSame('<p>Своё</p>', Page::where('slug', 'agreement')->value('body'));
    }

    public function test_admin_edits_text(): void
    {
        $this->seed(PageSeeder::class);
        $this->actingAs(User::factory()->create());
        $page = Page::first();

        Livewire::test(EditTextPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title' => 'Соглашение', 'body' => '<h2>Новый раздел</h2><p>Текст</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Соглашение', $page->fresh()->title);
        $this->assertStringContainsString('Новый раздел', $page->fresh()->body);
    }
}
