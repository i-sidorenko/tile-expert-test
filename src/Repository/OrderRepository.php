<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Order;
use App\Order\Stats\GroupBy;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * @return list<array{period: string, count: int|string}>
     * @throws Exception
     */
    public function countByPeriod(GroupBy $groupBy, int $limit, int $offset): array
    {
        $q = 'SELECT DATE_FORMAT(create_date, :dateFormat) AS period, COUNT(*) AS count
             FROM orders
             GROUP BY period
             ORDER BY period DESC
             LIMIT :limit OFFSET :offset';

        return $this->getEntityManager()->getConnection()
            ->fetchAllAssociative($q, [
                'dateFormat' => $groupBy->getSqlFormat(),
                'limit' => $limit,
                'offset' => $offset,
            ], [
                'dateFormat' => ParameterType::STRING,
                'limit' => ParameterType::INTEGER,
                'offset' => ParameterType::INTEGER,
            ]);
    }

    /**
     * @throws Exception
     */
    public function countPeriods(GroupBy $groupBy): int
    {
        $q = 'SELECT COUNT(DISTINCT DATE_FORMAT(create_date, :dateFormat)) FROM orders';
        $params = ['dateFormat' => $groupBy->getSqlFormat()];
        $types = ['dateFormat' => ParameterType::STRING];

        return (int) $this->getEntityManager()->getConnection()->fetchOne($q, $params, $types);
    }

    /**
     *
     * @param list<int> $ids
     *
     * @return list<Order>
     */
    public function findByIdsInOrder(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $byId = [];
        foreach ($this->findBy(['id' => $ids]) as $order) {
            $byId[$order->getId()] = $order;
        }

        return array_values(array_filter(array_map(static fn (int $id) => $byId[$id] ?? null, $ids)));
    }
}
