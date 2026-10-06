<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\Orders;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderControllerTest extends WebTestCase
{
    public function testReturnsOrderWithArticles(): void
    {
        $client = self::createClient();
        $order = Orders::create(self::getContainer()->get(EntityManagerInterface::class), '2025-05-17 12:30:00', ['email' => 'mario@example.com']);

        $client->request('GET', '/api/orders/'.$order->getId());

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertSame($order->getId(), $data['id']);
        self::assertSame($order->getNumber(), $data['number']);
        self::assertSame('mario@example.com', $data['email']);
        self::assertSame('2025-05-17 12:30:00', $data['create_date']);
        self::assertSame('EUR', $data['currency']);
        self::assertTrue($data['address_equal']);
        self::assertCount(1, $data['articles']);
        self::assertEquals(['article_id' => 628660, 'price' => '59.99', 'amount' => '14.400'], array_intersect_key($data['articles'][0], ['article_id' => 0, 'price' => 0, 'amount' => 0]));
    }

    public function testDoesNotExposeSecrets(): void
    {
        $client = self::createClient();
        $order = Orders::create(self::getContainer()->get(EntityManagerInterface::class));
        $order->setBankDetails('IBAN IT60X0542811101000000123456');
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $client->request('GET', '/api/orders/'.$order->getId());

        $data = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertArrayNotHasKey('token', $data);
        self::assertArrayNotHasKey('bank_details', $data);
        self::assertArrayNotHasKey('order', $data['articles'][0]);
    }

    public function testUnknownOrderReturns404(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/orders/999999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testNonNumericIdIsNotRouted(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/orders/abc');

        self::assertResponseStatusCodeSame(404);
    }
}
