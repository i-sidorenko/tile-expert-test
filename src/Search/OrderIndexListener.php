<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/**
 * Держит индекс Manticore в синхроне с таблицей orders.
 *
 * Изменения копятся в рамках flush и отправляются одним REPLACE после него.
 * Ошибка поиска не должна ломать сохранение заказа — логируем, а расхождение
 * лечится `app:search:reindex`. В проде это стоит вынести в Messenger (async + retry).
 */
#[AsEntityListener(event: Events::postPersist, entity: Order::class)]
#[AsEntityListener(event: Events::postUpdate, entity: Order::class)]
#[AsEntityListener(event: Events::preRemove, entity: Order::class)]
#[AsDoctrineListener(event: Events::postFlush)]
final class OrderIndexListener
{
    /** @var array<int, Order> */
    private array $toIndex = [];
    /** @var list<int> */
    private array $toDelete = [];

    public function __construct(
        private readonly OrderSearchIndex $index,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function postPersist(Order $order): void
    {
        $this->toIndex[(int) $order->getId()] = $order;
    }

    public function postUpdate(Order $order): void
    {
        $this->toIndex[(int) $order->getId()] = $order;
    }

    public function preRemove(Order $order): void
    {
        $this->toDelete[] = (int) $order->getId();
        unset($this->toIndex[(int) $order->getId()]);
    }

    public function postFlush(): void
    {
        [$index, $delete] = [$this->toIndex, $this->toDelete];
        $this->toIndex = $this->toDelete = [];

        try {
            $this->index->index(array_values($index));
            $this->index->delete($delete);
        } catch (SearchUnavailableException $e) {
            $this->logger->error('Failed to sync orders with Manticore', ['ids' => [...array_keys($index), ...$delete], 'exception' => $e]);
        }
    }
}
