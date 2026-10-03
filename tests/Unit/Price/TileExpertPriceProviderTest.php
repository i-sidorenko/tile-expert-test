<?php

declare(strict_types=1);

namespace App\Tests\Unit\Price;

use App\Price\Exception\PriceUnavailableException;
use App\Price\Exception\ProductNotFoundException;
use App\Price\PriceRequest;
use App\Price\TileExpertPriceParser;
use App\Price\TileExpertPriceProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class TileExpertPriceProviderTest extends TestCase
{
    private const string ARTICLE = 'k263-arteseta-camoscio-s000628660';

    public function testRequestsProductPageAndCachesPrice(): void
    {
        $requests = [];
        $client = new MockHttpClient(static function (string $method, string $url) use (&$requests): MockResponse {
            $requests[] = $url;

            return new MockResponse(file_get_contents(__DIR__.'/../../Fixtures/tile-expert/product.html'));
        }, 'https://tile.expert');

        $provider = $this->provider($client);
        $product = new PriceRequest('marca-corona', 'arteseta', self::ARTICLE);

        $first = $provider->getPrice($product);
        $second = $provider->getPrice($product);

        self::assertSame(59.99, $first);
        self::assertSame(59.99, $second);
        self::assertSame(['https://tile.expert/it/tile/marca-corona/arteseta/a/'.self::ARTICLE], $requests, 'second call must hit the cache');
    }

    public function testMaps404ToProductNotFound(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->provider(new MockHttpClient(new MockResponse('', ['http_code' => 404])))
            ->getPrice(new PriceRequest('marca-corona', 'arteseta', 'nope'));
    }

    public function testMapsServerErrorToUnavailable(): void
    {
        $this->expectException(PriceUnavailableException::class);

        $this->provider(new MockHttpClient(new MockResponse('', ['http_code' => 503])))
            ->getPrice(new PriceRequest('marca-corona', 'arteseta', self::ARTICLE));
    }

    public function testMapsTransportErrorToUnavailable(): void
    {
        $this->expectException(PriceUnavailableException::class);

        $this->provider(new MockHttpClient(new MockResponse('', ['error' => 'Connection refused'])))
            ->getPrice(new PriceRequest('marca-corona', 'arteseta', self::ARTICLE));
    }

    private function provider(MockHttpClient $client): TileExpertPriceProvider
    {
        return new TileExpertPriceProvider($client, new TileExpertPriceParser(), new ArrayAdapter(), new NullLogger(), 'it');
    }
}
