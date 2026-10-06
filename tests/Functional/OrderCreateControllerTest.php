<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderCreateControllerTest extends WebTestCase
{
    public function testCreatesOrder(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/orders', [
            'name' => 'REST order',
            'email' => 'anna@example.com',
            'client_name' => 'Anna',
            'locale' => 'de',
            'currency' => 'EUR',
            'pay_type' => 2,
            'articles' => [
                ['article_id' => 10, 'amount' => 2.88, 'price' => '59.99', 'weight' => 10, 'packaging_count' => 1.44, 'pallet' => 57.6, 'packaging' => 1.44],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertResponseHeaderSame('location', '/api/orders/'.$data['id']);

        $order = self::getContainer()->get(EntityManagerInterface::class)->find(Order::class, $data['id']);
        self::assertSame('de', $order->getLocale());
        self::assertSame('2.880', $order->getArticles()->first()->getAmount());
    }

    public function testValidatesPayload(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/orders', ['name' => '', 'locale' => 'italian', 'articles' => [['article_id' => -1]]]);

        self::assertResponseStatusCodeSame(422);
        $paths = array_column(json_decode((string) $client->getResponse()->getContent(), true)['violations'], 'propertyPath');
        foreach (['name', 'email', 'locale', 'pay_type', 'articles[0].article_id', 'articles[0].price'] as $expected) {
            self::assertContains($expected, $paths);
        }
    }
}
