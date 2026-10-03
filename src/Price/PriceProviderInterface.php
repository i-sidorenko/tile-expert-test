<?php

namespace App\Price;

interface PriceProviderInterface
{
    public function getPrice(PriceRequest $product): float;
}
