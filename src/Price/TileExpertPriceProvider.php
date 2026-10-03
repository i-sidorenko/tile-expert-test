<?php

declare(strict_types=1);

namespace App\Price;

use App\Price\Exception\PriceUnavailableException;
use App\Price\Exception\ProductNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class TileExpertPriceProvider implements PriceProviderInterface
{
    public function __construct(
        #[Target('tile_expert.client')]
        private HttpClientInterface $client,
        private TileExpertPriceParser $parser,
        #[Target('cache.prices')]
        private CacheInterface $cache,
        private LoggerInterface $logger,
        #[Autowire(param: 'app.tile_expert.locale')]
        private string $locale,
    ) {
    }

    public function getPrice(PriceRequest $product): float
    {
        $key = 'price.'.hash('xxh128', implode('/', [$this->locale, $product->factory, $product->collection, $product->article]));

        return $this->cache->get($key, fn (ItemInterface $item): float => $this->fetch($product));
    }

    private function fetch(PriceRequest $product): float
    {
        $path = \sprintf('/%s/tile/%s/%s/a/%s', $this->locale, rawurlencode($product->factory), rawurlencode($product->collection), rawurlencode($product->article));

        try {
            $response = $this->client->request('GET', $path);
            $status = $response->getStatusCode();
            if (404 === $status) {
                throw new ProductNotFoundException(\sprintf('Product "%s/%s/%s" was not found on tile.expert.', $product->factory, $product->collection, $product->article));
            }
            if (200 !== $status) {
                throw new PriceUnavailableException(\sprintf('tile.expert responded with HTTP %d.', $status));
            }
            $html = $response->getContent();
        } catch (HttpClientException $e) {
            $this->logger->error('tile.expert request failed', ['path' => $path, 'exception' => $e]);
            throw new PriceUnavailableException('tile.expert is unavailable.', previous: $e);
        }

        return $this->parser->parse($html, $product->article);
    }
}
