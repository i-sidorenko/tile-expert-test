<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Order;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * RT-таблица заказов в Manticore: схема, индексация и полнотекстовый поиск.
 */
class OrderSearchIndex
{
    /** Полнотекстовые поля и их вес в ранжировании */
    private const array FIELDS = [
        'number' => 10,
        'email' => 8,
        'client_surname' => 6,
        'client_name' => 5,
        'company_name' => 5,
        'name' => 3,
        'delivery_city' => 2,
        'delivery_address' => 1,
        'description' => 1,
    ];

    private const int MIN_INFIX_LEN = 3;
    private const string FIELD_SEPARATOR = "\x1F";

    /** Manticore по умолчанию отдаёт не больше 1000 совпадений; глубже листать не даём */
    public const int MAX_RESULTS = 10000;

    public function __construct(
        private readonly ManticoreClient $client,
        #[Autowire(param: 'app.manticore.table')]
        private readonly string $table,
    ) {
    }

    public function create(bool $recreate = false): void
    {
        if ($recreate) {
            $this->client->execute("DROP TABLE IF EXISTS {$this->table}");
        }

        $fields = implode(', ', array_map(static fn (string $f) => "{$f} text", array_keys(self::FIELDS)));
        // min_infix_len — поиск по части слова (ross -> Rossi, exampl -> example.com)
        $this->client->execute(<<<SQL
            CREATE TABLE IF NOT EXISTS {$this->table} ({$fields}, status uint, create_date timestamp)
            morphology='stem_enru' min_infix_len='3' index_exact_words='1'
            SQL);
    }

    /**
     * @param iterable<Order> $orders
     */
    public function index(iterable $orders): void
    {
        $rows = [];
        foreach ($orders as $order) {
            $rows[] = '('.implode(', ', array_map($this->client->quote(...), $this->document($order))).')';
        }
        if ([] === $rows) {
            return;
        }

        $columns = implode(', ', ['id', ...array_keys(self::FIELDS), 'status', 'create_date']);
        $this->client->execute("REPLACE INTO {$this->table} ({$columns}) VALUES ".implode(', ', $rows));
    }

    /**
     * @param list<int> $ids
     */
    public function delete(array $ids): void
    {
        if ([] !== $ids) {
            $this->client->execute("DELETE FROM {$this->table} WHERE id IN (".implode(', ', array_map('intval', $ids)).')');
        }
    }

    public function search(string $query, ?int $status, int $limit, int $offset): SearchResult
    {
        $match = self::buildMatch($query);
        if ('' === $match) {
            return new SearchResult([], 0);
        }

        $where = 'MATCH('.$this->client->quote($match).')';
        if (null !== $status) {
            $where .= ' AND status = '.$status;
        }
        $weights = implode(', ', array_map(static fn (string $f, int $w) => "{$f}={$w}", array_keys(self::FIELDS), self::FIELDS));

        $rows = $this->client->fetchAll(\sprintf(
            "SELECT id, HIGHLIGHT({limit=300, before_match='<b>', after_match='</b>', field_separator='%s'}) AS highlight
             FROM %s WHERE %s
             ORDER BY WEIGHT() DESC, create_date DESC
             LIMIT %d, %d
             OPTION ranker=proximity_bm25, field_weights=(%s), max_matches=%d",
            self::FIELD_SEPARATOR, $this->table, $where, $offset, $limit, $weights, self::MAX_RESULTS,
        ));
        $meta = array_column($this->client->fetchAll('SHOW META'), 'Value', 'Variable_name');

        $highlights = [];
        foreach ($rows as $row) {
            // оставляем только поля, где есть совпадение
            $parts = array_filter(explode(self::FIELD_SEPARATOR, (string) $row['highlight']), static fn (string $p) => str_contains($p, '<b>'));
            $highlights[(int) $row['id']] = implode(' … ', array_map('trim', $parts));
        }

        return new SearchResult(
            ids: array_map(static fn (array $row) => (int) $row['id'], $rows),
            total: (int) ($meta['total_found'] ?? 0),
            highlights: $highlights,
        );
    }

    /**
     * Запрос пользователя -> выражение MATCH.
     *
     * Всё, что не буква и не цифра, для Manticore и так разделитель слов, поэтому режем по ним —
     * заодно операторы языка запросов не могут попасть в MATCH (экранирование не нужно).
     * Каждое слово ищем и как есть (со стеммингом), и как подстроку: "ross" найдёт "Rossi", "rossi786".
     * Слова объединяются по AND.
     */
    public static function buildMatch(string $query): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(
            static fn (string $w) => mb_strlen($w) >= self::MIN_INFIX_LEN ? "({$w} | *{$w}*)" : $w,
            \array_slice(array_unique($words), 0, 10),
        ));
    }

    /**
     * @return array<string, string|int|null>
     */
    private function document(Order $order): array
    {
        return [
            'id' => (int) $order->getId(),
            'number' => $order->getNumber(),
            'email' => $order->getEmail(),
            'client_surname' => $order->getClientSurname(),
            'client_name' => $order->getClientName(),
            'company_name' => $order->getCompanyName(),
            'name' => $order->getName(),
            'delivery_city' => $order->getDeliveryCity(),
            'delivery_address' => $order->getDeliveryAddress(),
            'description' => $order->getDescription(),
            'status' => $order->getStatus(),
            'create_date' => $order->getCreateDate()->getTimestamp(),
        ];
    }
}
