<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * @template T
 */
final readonly class Page
{
    public int $totalPages;

    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $totalItems,
    ) {
        $this->totalPages = (int) ceil($totalItems / $perPage);
    }

    public static function offset(int $page, int $perPage): int
    {
        return ($page - 1) * $perPage;
    }
}
