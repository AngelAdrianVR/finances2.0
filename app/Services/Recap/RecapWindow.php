<?php

namespace App\Services\Recap;

use Carbon\CarbonInterface;

/**
 * The annual recap is only promoted between December 24 and the end of the year.
 */
class RecapWindow
{
    public const START_MONTH = 12;

    public const START_DAY = 24;

    public function isOpen(?CarbonInterface $date = null): bool
    {
        $date ??= now();

        return $date->month === self::START_MONTH && $date->day >= self::START_DAY;
    }
}
