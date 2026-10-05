<?php

declare(strict_types=1);

namespace App\Order\Stats;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrderStatsRequest
{
    public function __construct(
        #[Assert\NotNull(message: 'group_by must be one of: day, month, year.')]
        public GroupBy $groupBy = GroupBy::Month,
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public int $perPage = 20,
    ) {
    }
}
