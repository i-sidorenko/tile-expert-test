<?php

namespace App\Tests\Unit\Price;

use App\Price\Exception\PriceUnavailableException;
use App\Price\TileExpertPriceParser;
use PHPUnit\Framework\TestCase;

class TileExpertPriceParserTest extends TestCase
{
    private TileExpertPriceParser $parser;

    protected function setUp(): void
    {
        $this->parser = new TileExpertPriceParser();
    }

    public function testTakesPriceOfRequestedArticleFromStore(): void
    {
        $html = file_get_contents(__DIR__.'/../../Fixtures/tile-expert/product.html');

        self::assertSame(59.99, $this->parser->parse($html, 'k263-arteseta-camoscio-s000628660'));
        self::assertSame(63.99, $this->parser->parse($html, 'k271-arteseta-cobalto-riga-s000628667'));
    }

    public function testFallsBackToCountryPriceWhenNoVolumeDiscounts(): void
    {
        $html = $this->store(['url' => 'a1', 'priceEuroDe' => 41.5]);

        self::assertSame(41.5, $this->parser->parse($html, 'a1'));
    }

    public function testFallsBackToRenderedPriceTagWhenStoreIsMissing(): void
    {
        $html = '<div><span class="js-price-tag" data-price-raw="12.5">12,5</span><span class="js-price-tag" data-price-raw="11.15"></span></div>';

        self::assertSame(12.5, $this->parser->parse($html, 'any'));
    }

    public function testFallsBackToPriceTagWhenStoreIsBroken(): void
    {
        $html = '<script type="application/json" data-js-react-on-rails-store="appStore">{broken</script>'
            .'<span class="js-price-tag" data-price-raw="10"></span>';

        self::assertSame(10.0, $this->parser->parse($html, 'any'));
    }

    public function testThrowsWhenPriceIsAbsent(): void
    {
        $this->expectException(PriceUnavailableException::class);
        $this->parser->parse('<script type="application/ld+json">{"offers":{"price":"107.98"}}</script>', 'any');
    }

    /**
     * @param array<string, mixed> $element
     */
    private function store(array $element): string
    {
        return '<script type="application/json" data-js-react-on-rails-store="appStore">'
            .json_encode(['slider' => ['elements' => ['1' => $element]]])
            .'</script>';
    }
}
