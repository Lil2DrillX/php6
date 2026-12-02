<?php
declare(strict_types=1);
namespace Course\Accounts;

use Course\Domain\ItemData;

/** Дополнение к репозиторию № 4; его существующие методы сохраняются. */
final class AdminItems
{
    public function __construct(private \PDO $pdo) {}
    public function update(int $id, ItemData $data): void
    {
        throw new \RuntimeException('TODO P05-UPDATE');
    }
    public function delete(int $id): void
    {
        throw new \RuntimeException('TODO P05-DELETE');
    }
}
