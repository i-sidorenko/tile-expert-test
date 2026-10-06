<?php

declare(strict_types=1);

namespace App\Order\Create;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Данные для создания заказа — общие для SOAP и REST.
 */
final class CreateOrderInput
{
    #[Assert\NotBlank, Assert\Length(max: 200)]
    public ?string $name = null;

    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 254)]
    public ?string $email = null;

    #[Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $clientName = null;

    #[Assert\Length(max: 255)]
    public ?string $clientSurname = null;

    #[Assert\Length(max: 255)]
    public ?string $companyName = null;

    #[Assert\Length(max: 1000)]
    public ?string $description = null;

    #[Assert\NotBlank, Assert\Regex('/^[a-z]{2}(_[A-Z]{2})?$/')]
    public ?string $locale = null;

    #[Assert\NotBlank, Assert\Currency]
    public string $currency = 'EUR';

    #[Assert\NotBlank, Assert\Length(max: 3)]
    public string $measure = 'm';

    #[Assert\NotNull, Assert\PositiveOrZero]
    public ?int $payType = null;

    #[Assert\PositiveOrZero]
    public int $vatType = 0;

    #[Assert\Length(max: 100)]
    public ?string $vatNumber = null;

    #[Assert\Length(max: 50)]
    public ?string $taxNumber = null;

    #[Assert\Positive]
    public ?int $userId = null;

    /** Хеш пользователя; если не передан — генерируется */
    #[Assert\Length(max: 64)]
    public ?string $token = null;

    /** 0 - адрес клиента, 1 - адрес склада */
    #[Assert\Choice(choices: [0, 1])]
    public int $deliveryType = 0;

    #[Assert\Positive]
    public ?int $deliveryCountry = null;

    #[Assert\Length(max: 20)]
    public ?string $deliveryIndex = null;

    #[Assert\Length(max: 50)]
    public ?string $deliveryRegion = null;

    #[Assert\Length(max: 200)]
    public ?string $deliveryCity = null;

    #[Assert\Length(max: 300)]
    public ?string $deliveryAddress = null;

    #[Assert\Length(max: 200)]
    public ?string $deliveryBuilding = null;

    #[Assert\Length(max: 30)]
    public ?string $deliveryApartmentOffice = null;

    #[Assert\Length(max: 20)]
    public ?string $deliveryPhoneCode = null;

    #[Assert\Length(max: 20)]
    public ?string $deliveryPhone = null;

    /** @var list<CreateOrderArticleInput> */
    #[Assert\Count(min: 1, max: 500), Assert\Valid]
    public array $articles = [];
}
