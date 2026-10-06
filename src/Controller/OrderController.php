<?php
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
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
}
