<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class FunnelChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Воронка';

    protected ?string $description = 'Визиты → просмотр товара → корзина → оформление → заказ (уникальные посетители)';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $from = Period::start($this->days());
        $byType = AnalyticsEvent::where('created_at', '>=', $from)
            ->selectRaw('type, COUNT(DISTINCT visitor_id) c')->groupBy('type')->pluck('c', 'type');
        $all = AnalyticsEvent::where('created_at', '>=', $from)->distinct()->count('visitor_id');

        $steps = [
            'Визиты' => $all,
            'Товар' => $byType['product_view'] ?? 0,
            'Корзина' => $byType['add_to_cart'] ?? 0,
            'Оформление' => $byType['checkout_start'] ?? 0,
            'Заказ' => $byType['order_placed'] ?? 0,
        ];

        return [
            'labels' => array_map(fn ($k, $v) => $k.($all ? ' ('.round($v / $all * 100).'%)' : ''), array_keys($steps), $steps),
            'datasets' => [['label' => 'Посетители', 'data' => array_values($steps), 'backgroundColor' => ['#d8c3a0', '#c9ab7c', '#b08d57', '#8f6f3f', '#3f6b55'], 'borderRadius' => 4]],
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
