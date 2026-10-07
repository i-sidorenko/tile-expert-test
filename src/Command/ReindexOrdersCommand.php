<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Order;
use App\Search\OrderSearchIndex;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:search:reindex', description: 'Create the Manticore orders table and (re)index all orders')]
final class ReindexOrdersCommand
{
    private const int BATCH = 500;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderSearchIndex $index,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Drop and create the table (after a schema change)')] bool $recreate = false,
    ): int {
        $this->index->create($recreate);

        $query = $this->em->createQueryBuilder()->select('o')->from(Order::class, 'o')->orderBy('o.id')->getQuery();
        $batch = [];
        $total = 0;
        foreach ($query->toIterable() as $order) {
            $batch[] = $order;
            if (\count($batch) === self::BATCH) {
                $total += $this->flush($batch);
            }
        }
        $total += $this->flush($batch);

        $io->success(\sprintf('Indexed %d orders.', $total));

        return Command::SUCCESS;
    }

    /**
     * @param list<Order> $batch
     */
    private function flush(array &$batch): int
    {
        $this->index->index($batch);
        $count = \count($batch);
        $batch = [];
        $this->em->clear();

        return $count;
    }
}
