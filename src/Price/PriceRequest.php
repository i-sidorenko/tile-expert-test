<?php
declare(strict_types=1);

namespace App\Price;


use Symfony\Component\Validator\Constraints as Assert;

final readonly class PriceRequest
{
    private const string SLUG = '/^[a-z0-9][a-z0-9_-]*$/';

    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 150), Assert\Regex(self::SLUG)]
        public string $factory = '',
        #[Assert\NotBlank, Assert\Length(max: 150), Assert\Regex(self::SLUG)]
        public string $collection = '',
        #[Assert\NotBlank, Assert\Length(max: 255), Assert\Regex(self::SLUG)]
        public string $article = '',
    )
    {
    }
}
