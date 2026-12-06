<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;

/**
 * Where the cart reads its variants and their items: the stored rows, so that prices and availability are never
 * taken from the request or the session.
 *
 * @api
 */
interface CatalogueInterface
{
    /**
     * The variant and its item, or null when either is gone.
     *
     * @throws DbModelException
     */
    public function find(int $itemVariantId): ?CatalogueEntry;
}
