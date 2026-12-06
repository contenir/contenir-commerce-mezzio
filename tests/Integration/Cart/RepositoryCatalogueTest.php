<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Cart;

use Contenir\Commerce\Mezzio\Cart\RepositoryCatalogue;
use Contenir\Commerce\Mezzio\Factory\RepositoryCatalogueFactory;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Container\ArrayContainer;
use Contenir\Commerce\Mezzio\Tests\Trait\SqliteDatabaseTrait;
use Contenir\Commerce\Model\Repository\ItemRepository;
use Contenir\Commerce\Model\Repository\ItemVariantRepository;
use Contenir\Db\Model\Type\TypeRegistry;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('integration')]
#[Group('repository')]
final class RepositoryCatalogueTest extends TestCase
{
    use SqliteDatabaseTrait;

    private RepositoryCatalogue $catalogue;

    #[Test]
    public function aVariantThatIsNotStoredIsNotFound(): void
    {
        static::assertNull($this->catalogue->find(404));
    }

    #[Test]
    public function aVariantWhoseItemIsGoneIsNotFound(): void
    {
        $id = $this->insertVariant();
        $this->pdo->exec('DELETE FROM item');

        static::assertNull($this->catalogue->find($id));
    }

    #[Test]
    public function itFindsAStoredVariantWithItsItem(): void
    {
        $id = $this->insertVariant(
            title: 'Headland, Dawn',
            price: 4_500,
            stock: 3,
            label: 'A3',
        );
        $entry = $this->catalogue->find($id);

        static::assertSame(
            ['Headland, Dawn', 'A3', 4_500, 3, true],
            [
                $entry?->item->title,
                $entry?->variant->label,
                $entry?->variant->price,
                $entry?->variant->stock,
                $entry?->canSell(3),
            ],
        );
    }

    #[Test]
    public function itReadsTheRowsAsStoredNowEvenWhenAlreadyLoaded(): void
    {
        $id = $this->insertVariant(stock: 3);
        $this->catalogue->find($id);
        $this->pdo->exec("UPDATE item SET status = 'unlisted'");
        $this->pdo->exec('UPDATE item_variant SET stock = 1');
        $entry = $this->catalogue->find($id);

        static::assertSame([false, 1], [$entry?->item->isListed(), $entry?->variant->stock]);
    }

    protected function setUp(): void
    {
        $this->setUpDatabase();
        $this->catalogue = (new RepositoryCatalogueFactory())(new ArrayContainer([
            ItemRepository::class        => new ItemRepository($this->em),
            ItemVariantRepository::class => new ItemVariantRepository(
                $this->em,
                $this->adapter,
                TypeRegistry::withDefaults(),
            ),
        ]));
    }
}
