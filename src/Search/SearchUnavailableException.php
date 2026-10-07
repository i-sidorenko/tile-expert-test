<?php

declare(strict_types=1);

namespace App\Search;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(503)]
final class SearchUnavailableException extends \RuntimeException
{
}
