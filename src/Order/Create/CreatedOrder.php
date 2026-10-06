<?php

declare(strict_types=1);

namespace App\Order\Create;

use App\Entity\Order;

/**
 * Результат создания заказа (одинаковый для SOAP и REST).
 */
final readonly class CreatedOrder
{
    public function __construct(
        public int $id,
        public string $number,
        public string $hash,
        public int $status,
        public string $createDate,
    ) {
    }

    public static function fromOrder(Order $order): self
    {
        return new self(
            (int) $order->getId(),
            (string) $order->getNumber(),
            $order->getHash(),
            $order->getStatus(),
            $order->getCreateDate()->format(\DATE_ATOM),
        );
    }
}
