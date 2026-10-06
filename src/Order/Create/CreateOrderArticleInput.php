<?php

declare(strict_types=1);

namespace App\Order\Create;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateOrderArticleInput
{
    #[Assert\NotBlank, Assert\Positive]
    public ?int $articleId = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\Positive]
    public float|string|null $amount = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\PositiveOrZero]
    public float|string|null $price = null;

    #[Assert\Type('numeric'), Assert\PositiveOrZero]
    public float|string|null $priceEur = null;

    #[Assert\Currency]
    public ?string $currency = null;

    #[Assert\Length(max: 3)]
    public ?string $measure = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\PositiveOrZero]
    public float|string|null $weight = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\Positive]
    public float|string|null $packagingCount = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\PositiveOrZero]
    public float|string|null $pallet = null;

    #[Assert\NotBlank, Assert\Type('numeric'), Assert\Positive]
    public float|string|null $packaging = null;

    /** 1 - кратно упаковке, 2 - кратно палете, 3 - не меньше палеты */
    #[Assert\Choice(choices: [1, 2, 3])]
    public ?int $multiplePallet = null;

    public bool $swimmingPool = false;
}
