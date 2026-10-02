<?php
declare(strict_types=1);

namespace App\Command;

use App\Entity\Order;
use App\Entity\OrderArticle;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:orders:seed',
    description: 'Generate demo orders',
)]
class OrdersSeedCommand
{
    private const BATCH = 200;
    private const NAMES = ['Ivan', 'John', 'Inna', 'Anna', 'Olga', 'Sana'];
    private const SURNAMES = ['Ivanov', 'Petrov', 'Sidorov', 'Smith'];
    private const COLLECTIONS = ['Marca Corona Arteseta', 'Atlas Concorde Marvel', 'Refin Prexious', ''];
    private const COMPANIES = ['Trust Ltd', 'Comp2 Ltd', 'Partner & Partners', null, null];
    private const CITIES = ['Minsk', 'Moscow', 'Paris', 'London'];

    private const LOCALES = ['ru', 'en', 'fr', 'de'];


    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderRepository $orders,
    )
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('How many orders to create')] int $count = 1000,
        #[Option('Range for years')] int $years = 3,
        #[Option('if not empty not create new seed')] bool $ifEmpty = false,
    ): int
    {
        if ($ifEmpty && $this->orders->count([]) > 0) {
            $io->note('Orders table is not empty, skipping.');

            return Command::SUCCESS;
        }

        $to = time();
        $from = strtotime("-{$years} years", $to);
        $batch = [];

        $io->progressStart($count);

        for ($i = 0; $i < $count; ++$i) {

            $batch[] = $order = $this->makeOrder((new \DateTimeImmutable())->setTimestamp(random_int($from, $to)));
            $this->em->persist($order);

            if (\count($batch) === self::BATCH || $i === $count - 1) {
                $this->em->wrapInTransaction(function () use ($batch) {
                    $this->em->flush();
                    array_walk($batch, static fn(Order $o) => $o->assignNumber());
                    $this->em->flush();
                });
                $this->em->clear();
                $io->progressAdvance(\count($batch));
                $batch = [];
            }
        }
        $io->progressFinish();
        $io->success(\sprintf('Created %d orders.', $count));

        return Command::SUCCESS;
    }

    private function makeOrder(\DateTimeImmutable $createdAt): Order
    {
        $name = self::NAMES[array_rand(self::NAMES)];
        $surname = self::SURNAMES[array_rand(self::SURNAMES)];
        $collection = self::COLLECTIONS[array_rand(self::COLLECTIONS)];

        $order = (new Order(bin2hex(random_bytes(16)), 'Ordine ' . $collection, self::LOCALES[array_rand(self::LOCALES)], random_int(0, 3)))
            ->setCreateDate($createdAt)
            ->setStatus(random_int(1, 6))
            ->setClientName($name)
            ->setClientSurname($surname)
            ->setCompanyName(self::COMPANIES[array_rand(self::COMPANIES)])
            ->setEmail(strtolower(\sprintf('%s.%s%d@example.com', $name, preg_replace('/\W/u', '', $surname), random_int(1, 999))))
            ->setDeliveryCity(self::CITIES[array_rand(self::CITIES)])
            ->setDeliveryAddress(\sprintf('Via %s, %d', self::SURNAMES[array_rand(self::SURNAMES)], random_int(1, 200)))
            ->setDeliveryCountry(random_int(1, 30))
            ->setDelivery(\sprintf('%d.%02d', random_int(0, 300), random_int(0, 99)))
            ->setDescription(0 === random_int(0, 3) ? 'Lorem ispus bla-bla-bla' : null);

        for ($j = 0, $n = random_int(1, 4); $j < $n; ++$j) {
            $price = random_int(1500, 12000) / 100;
            $order->addArticle((new OrderArticle())
                ->setArticleId(random_int(1, 400000))
                ->setAmount(\sprintf('%.3f', random_int(1, 120) * 1.44))
                ->setPrice(\sprintf('%.2f', $price))
                ->setPriceEur(\sprintf('%.2f', $price))
                ->setCurrency('EUR')
                ->setMeasure('m')
                ->setWeight(\sprintf('%.3f', random_int(10, 40)))
                ->setPackagingCount('1.440')
                ->setPallet('57.600')
                ->setPackaging('1.440'));
        }

        return $order;
    }
}
