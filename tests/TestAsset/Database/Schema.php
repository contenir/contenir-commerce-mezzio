<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Database;

/**
 * The item and variant tables in SQLite form, with the columns contenir-commerce's entities map.
 */
final class Schema
{
    /**
     * @return list<string>
     */
    public static function create(): array
    {
        return [
            'CREATE TABLE item (
                item_id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, description TEXT,
                status TEXT NOT NULL DEFAULT \'listed\', created TEXT, updated TEXT
            )',
            'CREATE TABLE item_variant (
                item_variant_id INTEGER PRIMARY KEY AUTOINCREMENT, item_id INTEGER NOT NULL, label TEXT, sku TEXT,
                price INTEGER NOT NULL DEFAULT 0, stock INTEGER, shipping_class_id INTEGER, sequence INTEGER NOT NULL DEFAULT 0,
                created TEXT, updated TEXT
            )',
        ];
    }
}
