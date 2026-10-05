<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Order;
use App\Entity\OrderArticle;
use Doctrine\ORM\EntityManagerInterface;

final class Orders
{
    /**
     * @param array<string, string> $fields
     */
    public static function create(EntityManagerInterface $em, string $createdAt = 'now', array $fields = []): Order
    {
        $order = (new Order(bin2hex(random_bytes(8)), $fields['name'] ?? 'Test order', 'it', 1))
            ->setCreateDate(new \DateTimeImmutable($createdAt))
            ->setEmail($fields['email'] ?? 'client@example.com')
            ->setClientName($fields['client_name'] ?? 'Mario')
            ->setClientSurname($fields['client_surname'] ?? 'Rossi')
            ->setDeliveryCity($fields['delivery_city'] ?? 'Milano');

        $order->addArticle((new OrderArticle())
            ->setArticleId(628660)
            ->setAmount('14.400')
            ->setPrice('59.99')
            ->setPriceEur('59.99')
            ->setCurrency('EUR')
            ->setMeasure('m')
            ->setWeight('23.500')
            ->setPackagingCount('1.440')
            ->setPallet('57.600')
            ->setPackaging('1.440'));

        $em->persist($order);
        $em->flush();
        $order->assignNumber();
        $em->flush();

        return $order;
    }
}
