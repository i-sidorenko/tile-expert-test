<?php

declare(strict_types=1);

namespace App\Controller;

use App\Order\Stats\OrderStatsProvider;
use App\Order\Stats\OrderStatsRequest;
use App\Order\Stats\OrderStatsResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;

final class OrderStatsController extends AbstractController
{
    #[Route('/api/orders/stats', name: 'api_orders_stats', methods: ['GET'], format: 'json')]
    #[OA\Get(summary: 'Количество заказов по дням / месяцам / годам с пагинацией')]
    #[OA\Tag(name: 'Orders')]
    #[OA\Parameter(name: 'group_by', in: 'query', schema: new OA\Schema(type: 'string', default: 'month', enum: ['day', 'month', 'year']))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1, minimum: 1))]
    #[OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100, minimum: 1))]
    #[OA\Response(response: 200, description: 'Страница статистики', content: new Model(type: OrderStatsResponse::class))]
    #[OA\Response(response: 400, description: 'Некорректные параметры')]
    public function __invoke(
        OrderStatsProvider $stats,
        #[MapQueryString(
            serializationContext: [BackedEnumNormalizer::ALLOW_INVALID_VALUES => true],
            validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        OrderStatsRequest $query = new OrderStatsRequest(),
    ): JsonResponse
    {
        return $this->json(OrderStatsResponse::fromPage(
            $query->groupBy,
            $stats->countByPeriod($query->groupBy, $query->page, $query->perPage),
        ));
    }
}
