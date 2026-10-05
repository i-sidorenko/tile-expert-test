<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Page;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    #[DataProvider('pages')]
    public function testTotalPages(int $total, int $perPage, int $expected): void
    {
        self::assertSame($expected, (new Page([], 1, $perPage, $total))->totalPages);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function pages(): iterable
    {
        yield 'empty' => [0, 20, 0];
        yield 'exact' => [40, 20, 2];
        yield 'remainder' => [41, 20, 3];
        yield 'single' => [1, 100, 1];
    }

    public function testOffset(): void
    {
        self::assertSame(0, Page::offset(1, 20));
        self::assertSame(40, Page::offset(3, 20));
    }
}
