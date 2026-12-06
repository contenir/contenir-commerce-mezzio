<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Catalogue;

use Contenir\Commerce\Mezzio\Cart\CatalogueEntry;
use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Override;

/**
 * A catalogue held in memory: the entries it is given, by variant id.
 */
final class InMemoryCatalogue implements CatalogueInterface
{
    /**
     * @var array<int, CatalogueEntry>
     */
    private array $entries = [];

    public function __construct(CatalogueEntry ...$entries)
    {
        foreach ($entries as $entry) {
            $this->entries[$entry->variant->itemVariantId ?? 0] = $entry;
        }
    }

    #[Override]
    public function find(int $itemVariantId): ?CatalogueEntry
    {
        return $this->entries[$itemVariantId] ?? null;
    }
}
