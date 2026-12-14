<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Models\Product;
use App\Support\Period;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;

class TopViewedProductsChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Топ-10 просматриваемых товаров';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $base = AnalyticsEvent::where('created_at', '>=', Period::start($this->days()))->whereNotNull('product_id');
        $views = (clone $base)->where('type', 'product_view')
            ->selectRaw('product_id, COUNT(DISTINCT visitor_id) c')->groupBy('product_id')->orderByDesc('c')->limit(10)->pluck('c', 'product_id');
        $carts = (clone $base)->where('type', 'add_to_cart')->whereIn('product_id', $views->keys())
            ->selectRaw('product_id, COUNT(DISTINCT visitor_id) c')->groupBy('product_id')->pluck('c', 'product_id');
        $names = Product::whereIn('id', $views->keys())->pluck('name', 'id');

        return [
            'labels' => $views->keys()->map(fn ($id) => Str::limit($names[$id] ?? '#'.$id, 28))->all(),
            'datasets' => [
                ['label' => 'Просмотры', 'data' => $views->values()->all(), 'backgroundColor' => '#d8c3a0', 'borderRadius' => 4],
                ['label' => 'В корзину', 'data' => $views->keys()->map(fn ($id) => (int) ($carts[$id] ?? 0))->all(), 'backgroundColor' => '#3f6b55', 'borderRadius' => 4],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
