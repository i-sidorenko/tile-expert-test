<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

final class TileExpertMockResponseFactory
{
    public function __invoke(string $method, string $url): MockResponse
    {
        if (str_ends_with($url, '/it/tile/marca-corona/arteseta/a/k263-arteseta-camoscio-s000628660')) {
            return new MockResponse(file_get_contents(__DIR__.'/../Fixtures/tile-expert/product.html'));
        }

        return new MockResponse('Not found', ['http_code' => 404]);
    }
}
