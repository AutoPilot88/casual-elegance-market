<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryTreeAdminTest extends TestCase
{
    use RefreshDatabase;

    private Category $women;
    private Category $dresses;
    private Category $evening;
    private Category $men;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->women = Category::create(['name' => 'Женщинам']);
        $this->men = Category::create(['name' => 'Мужчинам']);
        $this->dresses = Category::create(['name' => 'Платья', 'parent_id' => $this->women->id]);
        $this->evening = Category::create(['name' => 'Вечерние', 'parent_id' => $this->dresses->id]);
    }

    public function test_list_shows_one_level_at_a_time(): void
    {
        Livewire::test(ListCategories::class)
            ->assertCanSeeTableRecords([$this->women, $this->men])
            ->assertCanNotSeeTableRecords([$this->dresses, $this->evening]);

        Livewire::withQueryParams(['parent' => $this->women->id])->test(ListCategories::class)
            ->assertSee('Женщинам')
            ->assertCanSeeTableRecords([$this->dresses])
            ->assertCanNotSeeTableRecords([$this->women, $this->evening]);
    }

    public function test_search_looks_through_all_levels(): void
    {
        Livewire::test(ListCategories::class)
            ->searchTable('Вечерние')
            ->assertCanSeeTableRecords([$this->evening])
            ->assertSee('Женщинам / Платья');
    }

    public function test_create_prefills_parent(): void
    {
        Livewire::withQueryParams(['parent' => $this->dresses->id])->test(CreateCategory::class)
            ->assertSchemaStateSet(['parent_id' => $this->dresses->id])
            ->fillForm(['name' => 'Летние'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($this->dresses->id, Category::where('name', 'Летние')->value('parent_id'));
    }

    public function test_parent_options_exclude_own_subtree(): void
    {
        $options = Category::selectOptions($this->women->id);
        $this->assertArrayHasKey($this->men->id, $options);
        $this->assertArrayNotHasKey($this->women->id, $options);
        $this->assertArrayNotHasKey($this->dresses->id, $options);
        $this->assertArrayNotHasKey($this->evening->id, $options);
    }

    public function test_bulk_move_skips_cycles(): void
    {
        Livewire::test(ListCategories::class)
            ->callTableBulkAction('move', [$this->women, $this->men], data: ['parent_id' => $this->evening->id]);

        $this->assertNull($this->women->fresh()->parent_id);          // would be a cycle
        $this->assertSame($this->evening->id, $this->men->fresh()->parent_id);
    }

    public function test_deleting_category_moves_children_up(): void
    {
        $this->dresses->delete();
        $this->assertSame($this->women->id, $this->evening->fresh()->parent_id);
    }
}
