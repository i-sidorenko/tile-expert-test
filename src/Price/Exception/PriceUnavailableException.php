<?php

declare(strict_types=1);

namespace App\Price\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

/**
 * Источник недоступен или разметка страницы поменялась так, что цену не найти.
 */
#[WithHttpStatus(502)]
final class PriceUnavailableException extends \RuntimeException
{
}
