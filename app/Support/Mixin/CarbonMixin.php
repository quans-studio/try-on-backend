<?php

namespace App\Support\Mixin;

use Carbon\Month;
use Carbon\WeekDay;
use DateTimeInterface;
use Illuminate\Support\Carbon;

final class CarbonMixin
{
    public static function registerMacros(): void
    {
        /**
         * Create a carbon instance from a date or timestamp.
         *
         * @param DateTimeInterface|WeekDay|Month|string|int|float|null $time
         */
        Carbon::macro('parseWithTimestamp', function (DateTimeInterface|WeekDay|Month|string|int|float|null $time): ?Carbon {
            if ($time === null) {
                return null;
            }

            return is_numeric($time) && (int)$time <= PHP_INT_MAX && (int)$time >= 0
                ? Carbon::createFromTimestamp($time)
                : Carbon::parse($time);
        });
    }
}
