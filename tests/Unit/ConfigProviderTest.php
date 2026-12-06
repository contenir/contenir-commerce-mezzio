<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit;

use Contenir\Commerce\Mezzio\ConfigProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function itRegistersTheDependencies(): void
    {
        $provider = new ConfigProvider();

        static::assertSame(
            [['factories' => []], ['dependencies' => ['factories' => []]]],
            [$provider->getDependencies(), $provider()],
        );
    }
}
