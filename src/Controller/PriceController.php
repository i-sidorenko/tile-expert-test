<?php

declare(strict_types=1);

namespace App\Controller;

use App\Price\PriceProviderInterface;
use App\Price\PriceRequest;
use App\Price\PriceResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class PriceController extends AbstractController
{
    #[Route('/api/price', name: 'api_price', methods: ['GET'], format: 'json')]
    #[OA\Get(summary: 'Цена артикула в евро со страницы tile.expert')]
    #[OA\Tag(name: 'Price')]
    #[OA\Parameter(name: 'factory', in: 'query', required: true, example: 'marca-corona')]
    #[OA\Parameter(name: 'collection', in: 'query', required: true, example: 'arteseta')]
    #[OA\Parameter(name: 'article', in: 'query', required: true, example: 'k263-arteseta-camoscio-s000628660')]
    #[OA\Response(response: 200, description: 'Цена найдена', content: new Model(type: PriceResponse::class))]
    #[OA\Response(response: 400, description: 'Некорректные параметры')]
    #[OA\Response(response: 404, description: 'Товар не найден на tile.expert')]
    #[OA\Response(response: 502, description: 'tile.expert недоступен или цена не найдена на странице')]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] PriceRequest $query,
        PriceProviderInterface $prices,
    ): JsonResponse {
        return $this->json(new PriceResponse(
            price: $prices->getPrice($query),
            factory: $query->factory,
            collection: $query->collection,
            article: $query->article,
        ));
    }
}
