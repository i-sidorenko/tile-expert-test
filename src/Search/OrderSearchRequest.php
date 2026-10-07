<?php

declare(strict_types=1);

namespace App\Search;

use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrderSearchRequest
{
    public function __construct(
        /** Строка поиска: номер заказа, e-mail, имя/фамилия, компания, город, название... */
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $q = '',
        #[Assert\Positive]
        public ?int $status = null,
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public int $perPage = 20,
    ) {
    }

    #[Ignore]
    #[Assert\IsTrue(message: 'Too deep pagination: page * per_page must not exceed '.OrderSearchIndex::MAX_RESULTS.'.')]
    public function isWithinSearchWindow(): bool
    {
        return $this->page * $this->perPage <= OrderSearchIndex::MAX_RESULTS;
    }
}
