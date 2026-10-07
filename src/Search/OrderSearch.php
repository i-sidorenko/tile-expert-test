<?php

declare(strict_types=1);

namespace App\Search;

use App\Repository\OrderRepository;
use App\Shared\Page;

/**
 * Поиск заказов: Manticore отдаёт id в порядке релевантности, данные берём из MySQL (источник истины).
 */
final readonly class OrderSearch
{
    public function __construct(
        private OrderSearchIndex $index,
        private OrderRepository $orders,
    ) {
    }

    /**
     * @return Page<OrderSearchHit>
     */
    public function search(OrderSearchRequest $request): Page
    {
        $result = $this->index->search($request->q, $request->status, $request->perPage, Page::offset($request->page, $request->perPage));

        $hits = [];
        foreach ($this->orders->findByIdsInOrder($result->ids) as $order) {
            $hits[] = OrderSearchHit::fromOrder($order, $result->highlights[$order->getId()] ?? null);
        }

        return new Page($hits, $request->page, $request->perPage, $result->total);
    }
}
