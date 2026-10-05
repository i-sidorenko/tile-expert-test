<?php

declare(strict_types=1);

namespace App\Order\Stats;

use App\Repository\OrderRepository;
use App\Shared\Page;
use Doctrine\DBAL\Exception;

final readonly class OrderStatsProvider
{
    public function __construct(private OrderRepository $orders)
    {
    }

    /**
     * @return Page<PeriodCount>
     * @throws Exception
     */
    public function countByPeriod(GroupBy $groupBy, int $page, int $perPage): Page
    {
        $total = $this->orders->countPeriods($groupBy);
        $rows = $total > 0 ? $this->orders->countByPeriod($groupBy, $perPage, Page::offset($page, $perPage)) : [];

        return new Page(
            items: array_map(static fn (array $row) => new PeriodCount($row['period'], (int) $row['count']), $rows),
            page: $page,
            perPage: $perPage,
            totalItems: $total,
        );
    }
}
