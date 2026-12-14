<?php

namespace App\Filament\Pages;

use App\Filament\Widgets;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class VisitStats extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Статистика';

    protected static ?string $navigationLabel = 'Посещения';

    protected static ?string $title = 'Статистика посещений';

    protected static ?string $slug = 'stats/visits';

    protected function getHeaderWidgets(): array
    {
        return [
            Widgets\VisitsOverview::class,
            Widgets\VisitsChart::class,
            Widgets\FunnelChart::class,
            Widgets\SourcesChart::class,
            Widgets\DevicesChart::class,
            Widgets\TopViewedProductsChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
