<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Trait;

use Contenir\Commerce\Mezzio\Tests\TestAsset\Database\Schema;
use Contenir\Db\Model\EntityManager;
use PDO;
use PhpDb\Adapter\Adapter;
use PhpDb\Sqlite\AdapterPlatform;
use PhpDb\Sqlite\Pdo\Connection;
use PhpDb\Sqlite\Pdo\Driver;

/**
 * A fresh in-memory SQLite database with the item and variant tables per test, so nothing survives between tests.
 * Call setUpDatabase() from setUp().
 */
trait SqliteDatabaseTrait
{
    private Adapter $adapter;

    private EntityManager $em;

    private PDO $pdo;

    /**
     * Stores an item with one variant, returning the variant's id.
     */
    private function insertVariant(
        string $title = 'Headland, Dawn',
        int $price = 185_000,
        ?int $stock = 1,
        ?string $label = null,
        string $status = 'listed',
    ): int {
        $item = $this->pdo->prepare('INSERT INTO item (title, status) VALUES (:title, :status)');
        $item->execute(['title' => $title, 'status' => $status]);
        $variant = $this->pdo->prepare(
            'INSERT INTO item_variant (item_id, label, price, stock) VALUES (:item, :label, :price, :stock)',
        );
        $variant->execute([
            'item'  => $this->pdo->lastInsertId(),
            'label' => $label,
            'price' => $price,
            'stock' => $stock,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    private function setUpDatabase(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        foreach (Schema::create() as $statement) {
            $this->pdo->exec($statement);
        }

        $driver        = new Driver(connection: new Connection($this->pdo));
        $this->adapter = new Adapter($driver, new AdapterPlatform($driver));
        $this->em      = new EntityManager($this->adapter);
    }
}
