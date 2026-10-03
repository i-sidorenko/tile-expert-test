<?php
declare(strict_types=1);

namespace App\Price;

final readonly class PriceResponse
{
    public function __construct(
        public float $price,
        public string $factory,
        public string $collection,
        public string $article,
    )
    {
    }
}
