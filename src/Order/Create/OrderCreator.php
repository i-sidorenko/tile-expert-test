<?php

declare(strict_types=1);

namespace App\Order\Create;

use App\Entity\Order;
use App\Entity\OrderArticle;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Создание заказа независимо от транспорта (SOAP / REST). Вход уже провалидирован.
 */
final readonly class OrderCreator
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function create(CreateOrderInput $input): Order
    {
        return $this->em->wrapInTransaction(function () use ($input): Order {
            $order = (new Order($input->token ?? bin2hex(random_bytes(16)), (string) $input->name, (string) $input->locale, (int) $input->payType))
                ->setEmail($input->email)
                ->setClientName($input->clientName)
                ->setClientSurname($input->clientSurname)
                ->setCompanyName($input->companyName)
                ->setDescription($input->description)
                ->setCurrency($input->currency)
                ->setMeasure($input->measure)
                ->setVatType($input->vatType)
                ->setVatNumber($input->vatNumber)
                ->setTaxNumber($input->taxNumber)
                ->setUserId($input->userId)
                ->setDeliveryType($input->deliveryType)
                ->setDeliveryCountry($input->deliveryCountry)
                ->setDeliveryIndex($input->deliveryIndex)
                ->setDeliveryRegion($input->deliveryRegion)
                ->setDeliveryCity($input->deliveryCity)
                ->setDeliveryAddress($input->deliveryAddress)
                ->setDeliveryBuilding($input->deliveryBuilding)
                ->setDeliveryApartmentOffice($input->deliveryApartmentOffice)
                ->setDeliveryPhoneCode($input->deliveryPhoneCode)
                ->setDeliveryPhone($input->deliveryPhone);

            foreach ($input->articles as $item) {
                $order->addArticle((new OrderArticle())
                    ->setArticleId((int) $item->articleId)
                    ->setAmount(self::decimal($item->amount, 3))
                    ->setPrice(self::decimal($item->price, 2))
                    ->setPriceEur(null === $item->priceEur ? null : self::decimal($item->priceEur, 2))
                    ->setCurrency($item->currency ?? $input->currency)
                    ->setMeasure($item->measure ?? $input->measure)
                    ->setWeight(self::decimal($item->weight, 3))
                    ->setPackagingCount(self::decimal($item->packagingCount, 3))
                    ->setPallet(self::decimal($item->pallet, 3))
                    ->setPackaging(self::decimal($item->packaging, 3))
                    ->setMultiplePallet($item->multiplePallet)
                    ->setSwimmingPool($item->swimmingPool));
            }

            $this->em->persist($order);
            $this->em->flush();
            $order->assignNumber();
            $this->em->flush();

            return $order;
        });
    }

    private static function decimal(float|string|null $value, int $scale): string
    {
        return number_format((float) $value, $scale, '.', '');
    }
}
