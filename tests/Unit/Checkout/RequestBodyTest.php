<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\RequestBody;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RequestBodyTest extends TestCase
{
    /**
     * @return array<string, array{mixed, string}>
     */
    public static function bodies(): array
    {
        return [
            'a string'                  => [['field' => ' value '], ' value '],
            'no such field'             => [['other' => 'value'], ''],
            'a field that is no string' => [['field' => ['value']], ''],
            'a body that is no array'   => ['field=value', ''],
        ];
    }

    #[Test]
    #[DataProvider('bodies')]
    public function aFieldIsReadAsAString(mixed $body, string $expected): void
    {
        static::assertSame($expected, RequestBody::string($body, 'field'));
    }
}
