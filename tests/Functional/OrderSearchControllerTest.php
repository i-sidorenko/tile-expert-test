<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Search\OrderSearchIndex;
use App\Tests\Support\Orders;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderSearchControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(OrderSearchIndex::class)->create(recreate: true);
        $this->em = self::getContainer()->get(EntityManagerInterface::class);

        Orders::create($this->em, '2025-01-01', ['client_name' => 'Mario', 'client_surname' => 'Rossi', 'email' => 'mario.rossi@example.com', 'delivery_city' => 'Milano']);
        Orders::create($this->em, '2025-02-01', ['client_name' => 'Giulia', 'client_surname' => 'Rossini', 'email' => 'giulia@example.com', 'delivery_city' => 'Roma']);
        Orders::create($this->em, '2025-03-01', ['client_name' => 'Hans', 'client_surname' => 'Müller', 'email' => 'hans@example.de', 'delivery_city' => 'Berlin', 'name' => 'Bad Fliesen']);
    }

    public function testFindsByPartOfSurnameAcrossFields(): void
    {
        $data = $this->search(['q' => 'ross']);

        self::assertSame(2, $data['total_items']);
        self::assertEqualsCanonicalizing(['Rossi', 'Rossini'], array_column($data['items'], 'client_surname'));
    }

    public function testWordsAreCombinedWithAnd(): void
    {
        $data = $this->search(['q' => 'rossi milano']);

        self::assertSame(1, $data['total_items']);
        self::assertSame('mario.rossi@example.com', $data['items'][0]['email']);
        self::assertStringContainsString('<b>Milano</b>', $data['items'][0]['highlight']);
    }

    public function testFindsByOrderNumberAndEmail(): void
    {
        $order = Orders::create($this->em, 'now', ['email' => 'unique.person@example.org']);

        self::assertSame($order->getId(), $this->search(['q' => $order->getNumber()])['items'][0]['id']);
        self::assertSame($order->getId(), $this->search(['q' => 'unique.person@example.org'])['items'][0]['id']);
    }

    public function testUnicodeAndPagination(): void
    {
        self::assertSame(1, $this->search(['q' => 'müller'])['total_items']);

        $page = $this->search(['q' => 'example', 'per_page' => 2, 'page' => 2]);
        self::assertSame(3, $page['total_items']);
        self::assertSame(2, $page['total_pages']);
        self::assertCount(1, $page['items']);
    }

    public function testFiltersByStatus(): void
    {
        $order = Orders::create($this->em, 'now', ['client_surname' => 'Rossetti']);
        $order->setStatus(5);
        $this->em->flush(); // postUpdate -> переиндексация

        $data = $this->search(['q' => 'ross', 'status' => 5]);
        self::assertSame([$order->getId()], array_column($data['items'], 'id'));
    }

    public function testDeletedOrderDisappearsFromIndex(): void
    {
        $order = $this->search(['q' => 'hans'])['items'][0];
        $this->em->remove($this->em->find(\App\Entity\Order::class, $order['id']));
        $this->em->flush();

        self::assertSame(0, $this->search(['q' => 'hans'])['total_items']);
    }

    public function testOperatorsInQueryAreHarmless(): void
    {
        self::assertSame(0, $this->search(['q' => '") | @email -rossi* MAYBE'])['total_items']);
    }

    public function testValidation(): void
    {
        foreach ([[], ['q' => ''], ['q' => 'x', 'per_page' => 1000], ['q' => 'x', 'page' => 500, 'per_page' => 100]] as $query) {
            $this->client->request('GET', '/api/orders/search', $query);
            self::assertResponseStatusCodeSame(400, json_encode($query));
        }
    }

    /**
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed>
     */
    private function search(array $query): array
    {
        $this->client->request('GET', '/api/orders/search', $query);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }
}
