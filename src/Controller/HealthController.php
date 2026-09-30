<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class HealthController extends AbstractController
{
    #[Route('/api/health', name: 'api_health', methods: ['GET'])]
    #[OA\Tag(name: 'Service')]
    #[OA\Response(response: 200, description: 'Приложение живо')]
    public function __invoke(): JsonResponse
    {
        return $this->json(['status' => 'ok']);
    }
}
