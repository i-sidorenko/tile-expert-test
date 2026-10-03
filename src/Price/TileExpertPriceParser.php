<?php

declare(strict_types=1);

namespace App\Price;

use App\Price\Exception\PriceUnavailableException;
use Symfony\Component\DomCrawler\Crawler;

final class TileExpertPriceParser
{
    public function parse(string $html, string $article): float
    {
        $crawler = new Crawler($html);

        return $this->fromAppStore($crawler, $article)
            ?? $this->fromPriceTag($crawler)
            ?? throw new PriceUnavailableException(\sprintf('Price for article "%s" was not found on the page.', $article));
    }

    private function fromAppStore(Crawler $crawler, string $article): ?float
    {
        $script = $crawler->filter('script[data-js-react-on-rails-store="appStore"]');
        if (0 === $script->count()) {
            return null;
        }

        try {
            $store = json_decode($script->text('', false), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        foreach ($store['slider']['elements'] ?? [] as $element) {
            if (!\is_array($element) || ($element['url'] ?? null) !== $article) {
                continue;
            }

            $price = $element['discountsAmount'][0]['priceFl'] ?? null;
            if (is_numeric($price)) {
                return (float) $price;
            }

            foreach ($element as $key => $value) {
                if (\is_string($key) && preg_match('/^priceEuro[A-Z][a-z]$/', $key) && is_numeric($value)) {
                    return (float) $value;
                }
            }
        }

        return null;
    }

    private function fromPriceTag(Crawler $crawler): ?float
    {
        $tag = $crawler->filter('.js-price-tag[data-price-raw]');
        if (0 === $tag->count()) {
            return null;
        }

        $raw = $tag->first()->attr('data-price-raw');

        return is_numeric($raw) ? (float) $raw : null;
    }
}
