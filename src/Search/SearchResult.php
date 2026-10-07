<?php

declare(strict_types=1);

namespace App\Search;

final readonly class SearchResult
{
    /**
     * @param list<int>            $ids        в порядке релевантности
     * @param array<int, string>   $highlights id => фрагмент с подсвеченными совпадениями
     */
    public function __construct(
        public array $ids,
        public int $total,
        public array $highlights = [],
    ) {
    }
}
