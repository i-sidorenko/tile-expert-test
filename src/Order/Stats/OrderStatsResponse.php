<?php

declare(strict_types=1);

namespace App\Order\Stats;

use App\Shared\Page;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class OrderStatsResponse
{
    /**
     * @param list<PeriodCount> $items
     */
    public function __construct(
        public GroupBy $groupBy,
        public int $page,
        public int $perPage,
        public int $totalItems,
        public int $totalPages,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: PeriodCount::class)))]
        public array $items,
    ) {
    }

    /**
     * @param Page<PeriodCount> $page
     */
    public static function fromPage(GroupBy $groupBy, Page $page): self
    {
        return new self($groupBy, $page->page, $page->perPage, $page->totalItems, $page->totalPages, $page->items);
    }
}
