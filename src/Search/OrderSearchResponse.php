<?php

declare(strict_types=1);

namespace App\Search;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class OrderSearchResponse
{
    /**
     * @param list<OrderSearchHit> $items
     */
    public function __construct(
        public string $query,
        public int $page,
        public int $perPage,
        public int $totalItems,
        public int $totalPages,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: OrderSearchHit::class)))]
        public array $items,
    ) {
    }
}
