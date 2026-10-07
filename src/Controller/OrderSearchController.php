<?php

declare(strict_types=1);

namespace App\Controller;

use App\Search\OrderSearch;
use App\Search\OrderSearchRequest;
use App\Search\OrderSearchResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class OrderSearchController extends AbstractController
{
    #[Route('/api/orders/search', name: 'api_orders_search', methods: ['GET'], format: 'json')]
    #[OA\Get(summary: 'Полнотекстовый поиск заказов (Manticore)', description: 'Ищет по номеру, e-mail, имени/фамилии, компании, названию, городу/адресу и комментарию. Слова объединяются по AND, каждое ищется и целиком (со стеммингом), и как подстрока (от 3 символов).')]
    #[OA\Tag(name: 'Orders')]
    #[OA\Parameter(name: 'q', in: 'query', required: true, example: 'rossi milano')]
    #[OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1, minimum: 1))]
    #[OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100, minimum: 1))]
    #[OA\Response(response: 200, description: 'Найденные заказы по релевантности', content: new Model(type: OrderSearchResponse::class))]
    #[OA\Response(response: 400, description: 'Некорректные параметры')]
    #[OA\Response(response: 503, description: 'Manticore недоступен')]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] OrderSearchRequest $query,
        OrderSearch $search,
    ): JsonResponse {
        $page = $search->search($query);

        return $this->json(new OrderSearchResponse($query->q, $page->page, $page->perPage, $page->totalItems, $page->totalPages, $page->items));
    }
}
