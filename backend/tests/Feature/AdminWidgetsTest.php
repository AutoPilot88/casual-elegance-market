<?php

namespace Tests\Feature;

use App\Filament\Widgets;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_widgets_render_with_data(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::factory()->create());

        foreach ([
            Widgets\OrdersOverview::class, Widgets\VisitsOverview::class, Widgets\LatestOrders::class,
            Widgets\OrdersChart::class, Widgets\OrdersByStatusChart::class, Widgets\TopOrderedProductsChart::class,
            Widgets\VisitsChart::class, Widgets\FunnelChart::class, Widgets\SourcesChart::class,
            Widgets\DevicesChart::class, Widgets\TopViewedProductsChart::class,
        ] as $widget) {
            Livewire::test($widget)->assertOk();
            if (is_subclass_of($widget, \Filament\Widgets\ChartWidget::class)) {
                Livewire::test($widget)->set('filter', '7')->assertOk();
            }
        }
    }
}
