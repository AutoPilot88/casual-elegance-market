<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Support\Period;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;

class TopOrderedProductsChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Топ-10 товаров по продажам (шт.)';

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled)->where('created_at', '>=', Period::start($this->days())))
            ->selectRaw('product_name, SUM(quantity) q')->groupBy('product_name')->orderByDesc('q')->limit(10)->get();

        return [
            'labels' => $rows->map(fn ($r) => Str::limit($r->product_name, 28))->all(),
            'datasets' => [['label' => 'Продано, шт.', 'data' => $rows->pluck('q')->map(fn ($v) => (int) $v)->all(), 'backgroundColor' => '#b08d57', 'borderRadius' => 4]],
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['ticks' => ['precision' => 0]]]];
    }
}
