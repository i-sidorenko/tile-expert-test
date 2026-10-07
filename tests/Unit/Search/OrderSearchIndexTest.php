<?php

declare(strict_types=1);

namespace App\Tests\Unit\Search;

use App\Search\ManticoreClient;
use App\Search\OrderSearchIndex;
use App\Search\SearchUnavailableException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderSearchIndexTest extends TestCase
{
    #[DataProvider('queries')]
    public function testBuildMatch(string $query, string $expected): void
    {
        self::assertSame($expected, OrderSearchIndex::buildMatch($query));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function queries(): iterable
    {
        yield 'single word' => ['Rossi', '(rossi | *rossi*)'];
        yield 'several words are ANDed' => ['rossi  Milano', '(rossi | *rossi*) (milano | *milano*)'];
        yield 'words shorter than 3 are not expanded' => ['Via di 12', '(via | *via*) di 12'];
        yield 'email is split into words' => ['mario.rossi@example.com', '(mario | *mario*) (rossi | *rossi*) (example | *example*) (com | *com*)'];
        yield 'cyrillic' => ['Иванова', '(иванова | *иванова*)'];
        yield 'query syntax is neutralised' => ['") | @name -foo* "bar', '(name | *name*) (foo | *foo*) (bar | *bar*)'];
        yield 'duplicates removed' => ['rossi Rossi', '(rossi | *rossi*)'];
        yield 'nothing searchable' => ['  -- @@ ', ''];
    }

    public function testKeepsAtMostTenWords(): void
    {
        self::assertSame(10, substr_count(OrderSearchIndex::buildMatch(implode(' ', range(100, 130))), '|'));
    }

    public function testConnectionErrorIsWrapped(): void
    {
        $index = new OrderSearchIndex(new ManticoreClient('mysql:host=127.0.0.1;port=1'), 'orders');

        $this->expectException(SearchUnavailableException::class);
        $index->search('rossi', null, 10, 0);
    }
}
