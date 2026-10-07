<?php

declare(strict_types=1);

namespace App\Search;

use Symfony\Component\DependencyInjection\Attribute\Autowire;


class ManticoreClient
{
    private ?\PDO $pdo = null;

    public function __construct(
        #[Autowire(env: 'MANTICORE_DSN')]
        private readonly string $dsn,
    ) {
    }

    public function execute(string $sql): void
    {
        $this->run(static fn (\PDO $pdo) => $pdo->exec($sql));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql): array
    {
        return $this->run(static fn (\PDO $pdo) => $pdo->query($sql)->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function quote(string|int|null $value): string
    {
        return match (true) {
            null === $value => "''",
            \is_int($value) => (string) $value,
            default => $this->run(static fn (\PDO $pdo) => $pdo->quote($value)),
        };
    }

    /**
     * @template T
     *
     * @param callable(\PDO): T $callback
     *
     * @return T
     */
    private function run(callable $callback): mixed
    {
        try {
            $this->pdo ??= new \PDO($this->dsn, options: [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 3,
            ]);

            return $callback($this->pdo);
        } catch (\PDOException $e) {
            throw new SearchUnavailableException('Search engine error: '.$e->getMessage(), previous: $e);
        }
    }
}
