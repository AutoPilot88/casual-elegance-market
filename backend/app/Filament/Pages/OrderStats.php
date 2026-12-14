<?php

namespace App\Filament\Pages;

use App\Filament\Widgets;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class OrderStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Статистика';

    protected static ?string $navigationLabel = 'Заказы';

    protected static ?string $title = 'Статистика заказов';

    protected static ?string $slug = 'stats/orders';

    protected function getHeaderWidgets(): array
    {
        return [
            Widgets\OrdersOverview::class,
            Widgets\OrdersChart::class,
            Widgets\OrdersByStatusChart::class,
            Widgets\TopOrderedProductsChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
