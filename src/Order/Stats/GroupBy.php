<?php

declare(strict_types=1);

namespace App\Order\Stats;
enum GroupBy: string
{
    case Day = 'day';
    case Month = 'month';
    case Year = 'year';

    public function getSqlFormat() : string {
        return match($this) {
            self::Day => '%Y-%m-%d',
            self::Month => '%Y-%m',
            self::Year => '%Y'
        };
    }
}
