<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/** Helpers for "last N days" statistics. */
class Period
{
    public const OPTIONS = ['7' => '7 дней', '30' => '30 дней', '90' => '90 дней'];

    public static function days(?string $filter, int $default = 30): int
    {
        return in_array((int) $filter, [7, 30, 90], true) ? (int) $filter : $default;
    }

    public static function start(int $days): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays($days - 1);
    }

    /** Fill a [date => value] map with zeros for every day of the period. */
    public static function series(int $days, Collection $byDate): array
    {
        $labels = [];
        $values = [];
        foreach (CarbonPeriod::create(static::start($days), CarbonImmutable::today()) as $d) {
            $labels[] = $d->format('d.m');
            $values[] = (float) ($byDate[$d->toDateString()] ?? 0);
        }

        return [$labels, $values];
    }
}
