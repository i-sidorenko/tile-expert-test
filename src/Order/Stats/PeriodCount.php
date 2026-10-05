<?php

declare(strict_types=1);

namespace App\Order\Stats;

final readonly class PeriodCount
{
    public function __construct(
        public string $period,
        public int $count,
    ) {
    }
}
