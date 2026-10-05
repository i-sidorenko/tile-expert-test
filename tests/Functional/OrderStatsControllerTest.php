<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\Orders;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderStatsControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);

        foreach (['2024-01-10 10:00', '2024-01-10 18:00', '2024-01-25', '2024-03-01', '2025-07-15', '2025-07-15 23:59:59'] as $date) {
            Orders::create($em, $date);
        }
    }

    public function testGroupsByMonthNewestFirst(): void
    {
        $data = $this->get(['group_by' => 'month']);

        self::assertSame(['group_by' => 'month', 'page' => 1, 'per_page' => 20, 'total_items' => 3, 'total_pages' => 1], array_diff_key($data, ['items' => 0]));
        self::assertSame([
            ['period' => '2025-07', 'count' => 2],
            ['period' => '2024-03', 'count' => 1],
            ['period' => '2024-01', 'count' => 3],
        ], $data['items']);
    }

    public function testGroupsByYearAndDay(): void
    {
        self::assertSame([['period' => '2025', 'count' => 2], ['period' => '2024', 'count' => 4]], $this->get(['group_by' => 'year'])['items']);

        $days = $this->get(['group_by' => 'day'])['items'];
        self::assertCount(4, $days);
        self::assertContains(['period' => '2024-01-10', 'count' => 2], $days);
    }

    public function testPaginates(): void
    {
        $data = $this->get(['group_by' => 'day', 'page' => 2, 'per_page' => 3]);

        self::assertSame(4, $data['total_items']);
        self::assertSame(2, $data['total_pages']);
        self::assertSame([['period' => '2024-01-10', 'count' => 2]], $data['items']);
    }

    public function testDefaultsToMonth(): void
    {
        self::assertSame('month', $this->get([])['group_by']);
    }

    public function testRejectsInvalidParameters(): void
    {
        foreach ([['group_by' => 'week'], ['per_page' => 0], ['per_page' => 101], ['page' => 0]] as $query) {
            $this->client->request('GET', '/api/orders/stats', $query);
            self::assertResponseStatusCodeSame(400, json_encode($query));
        }
    }

    /**
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed>
     */
    private function get(array $query): array
    {
        $this->client->request('GET', '/api/orders/stats', $query);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }
}
