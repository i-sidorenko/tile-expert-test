<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Order;

final readonly class OrderSearchHit
{
    public function __construct(
        public int $id,
        public ?string $number,
        public int $status,
        public ?string $email,
        public ?string $clientName,
        public ?string $clientSurname,
        public ?string $companyName,
        public ?string $deliveryCity,
        public string $name,
        public string $createDate,
        /** Фрагменты совпавших полей, совпадения обёрнуты в <b></b> */
        public ?string $highlight,
    ) {
    }

    public static function fromOrder(Order $order, ?string $highlight): self
    {
        return new self(
            (int) $order->getId(),
            $order->getNumber(),
            $order->getStatus(),
            $order->getEmail(),
            $order->getClientName(),
            $order->getClientSurname(),
            $order->getCompanyName(),
            $order->getDeliveryCity(),
            $order->getName(),
            $order->getCreateDate()->format('Y-m-d H:i:s'),
            $highlight,
        );
    }
}
