<?php
declare(strict_types=1);
namespace Course\Repository;

use Course\Domain\Item;
use Course\Domain\ItemData;

final class PdoItemRepository implements ItemRepository
{
    public function __construct(private \PDO $pdo) {}
    private function item(array $row): Item
    {
        $ownerId = $row['owner_id'] === null ? null : (int) $row['owner_id'];

        return new Item(
            (int) $row['id'],
            $row['title'],
            $row['category'],
            (int) $row['quantity'],
            (int) $row['price_minor'],
            $ownerId
        );
    }
    // Готовый образец: запрос без внешнего ввода, поэтому без параметров.
    public function all(): array
    {
        $sql = 'SELECT id, title, category, quantity, price_minor, owner_id FROM items ORDER BY id';
        return array_map($this->item(...), $this->pdo->query($sql)->fetchAll());
    }
    public function find(int $id): ?Item
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, category, quantity, price_minor, owner_id FROM items WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row === false ? null : $this->item($row);
    }
    public function matching(string $query): array
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $pattern = '%' . $escaped . '%';

        $stmt = $this->pdo->prepare(
            'SELECT id, title, category, quantity, price_minor, owner_id FROM items WHERE title LIKE :pattern ESCAPE \'\\\\\' ORDER BY id'
        );
        $stmt->execute([':pattern' => $pattern]);

        return array_map($this->item(...), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }
    public function create(ItemData $data, int $ownerId): Item
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO items (title, category, quantity, price_minor, owner_id) VALUES (:title, :category, :quantity, :price_minor, :owner_id)'
        );
        $stmt->execute([
            ':title' => $data->title,
            ':category' => $data->category,
            ':quantity' => $data->quantity,
            ':price_minor' => $data->priceMinor,
            ':owner_id' => $ownerId,
        ]);

        $id = (int) $this->pdo->lastInsertId();

        return new Item($id, $data->title, $data->category, $data->quantity, $data->priceMinor, $ownerId);
    }
}
