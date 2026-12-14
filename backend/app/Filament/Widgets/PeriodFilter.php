<?php

namespace App\Filament\Widgets;

use App\Support\Period;

/** Adds a 7/30/90 days select to a ChartWidget (uses ChartWidget::$filter). */
trait PeriodFilter
{
    public function mount(): void
    {
        $this->filter ??= '30';
        parent::mount();
    }

    protected function getFilters(): ?array
    {
        return Period::OPTIONS;
    }

    protected function days(): int
    {
        return Period::days($this->filter);
    }
}
