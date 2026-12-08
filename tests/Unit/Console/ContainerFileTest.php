<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Console;

use Contenir\Commerce\Mezzio\Console\ContainerFile;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;

#[Group('unit')]
final class ContainerFileTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function pathProvider(): array
    {
        $assets = dirname(__DIR__, levels: 2) . '/TestAsset';

        return [
            'from the working directory' => ['Console/container.php', $assets],
            'absolute'                   => ["{$assets}/Console/container.php", '/nowhere'],
        ];
    }

    #[Test]
    public function aFileThatReturnsNoContainerIsRefused(): void
    {
        $assets = dirname(__DIR__, levels: 2) . '/TestAsset';

        $this->expectExceptionObject(new InvalidArgumentException(
            "{$assets}/Console/not-a-container.php must return a PSR-11 container, got array",
        ));

        ContainerFile::load('Console/not-a-container.php', $assets);
    }

    #[Test]
    public function aMissingFileIsRefused(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'There is no container file at /nowhere/config/container.php',
        ));

        ContainerFile::load(ContainerFile::DEFAULT, '/nowhere');
    }

    #[DataProvider('pathProvider')]
    #[Test]
    public function theContainerIsWhatTheFileReturns(string $path, string $cwd): void
    {
        static::assertTrue(ContainerFile::load($path, $cwd)->has('from-file'));
    }
}
