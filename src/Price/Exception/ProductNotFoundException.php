<?php

declare(strict_types=1);

namespace App\Price\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(404)]
final class ProductNotFoundException extends \RuntimeException
{
}
