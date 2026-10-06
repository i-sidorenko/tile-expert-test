<?php
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Order\Create\CreatedOrder;
use App\Order\Create\CreateOrderInput;
use App\Order\Create\OrderCreator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

class OrderController extends AbstractController
{
    #[Route('/api/orders/{id}', name: 'api_orders_get', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'], format: 'json')]
    #[OA\Get(summary: 'Один заказ вместе с позициями')]
    #[OA\Tag(name: 'Orders')]
    #[OA\Response(response: 200, description: 'Заказ', content: new Model(type: Order::class))]
    #[OA\Response(response: 404, description: 'Заказ не найден')]
    public function show(Order $order): JsonResponse
    {
        return $this->json($order, context: [
            'datetime_format' => 'Y-m-d H:i:s',
        ]);
    }

    #[Route('/api/orders', name: 'api_orders_create', methods: ['POST'], format: 'json')]
    #[OA\Post(summary: 'Создать заказ (REST-аналог SOAP createOrder)')]
    #[OA\Tag(name: 'Orders')]
    #[OA\RequestBody(required: true, content: new Model(type: CreateOrderInput::class))]
    #[OA\Response(response: 201, description: 'Заказ создан', content: new Model(type: CreatedOrder::class))]
    #[OA\Response(response: 422, description: 'Ошибка валидации')]
    public function create(#[MapRequestPayload] CreateOrderInput $input, OrderCreator $creator): JsonResponse
    {
        $created = CreatedOrder::fromOrder($creator->create($input));

        return $this->json($created, Response::HTTP_CREATED, [
            'Location' => $this->generateUrl('api_orders_get', ['id' => $created->id]),
        ]);
    }
}
