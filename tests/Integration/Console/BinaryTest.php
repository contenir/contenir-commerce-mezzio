<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Console;

use Contenir\Commerce\Mezzio\Console\SendQueuedEmailsCommand;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;
use function escapeshellarg;
use function exec;
use function implode;

use const PHP_BINARY;

/**
 * bin/contenir-commerce-emails as cron runs it, in a PHP process of its own.
 */
#[Group('integration')]
#[Group('console')]
final class BinaryTest extends TestCase
{
    #[Test]
    public function aMissingContainerFileIsAnError(): void
    {
        static::assertSame(
            [SendQueuedEmailsCommand::ERROR, 'There is no container file at /nowhere/container.php'],
            $this->runBinary('--container=/nowhere/container.php'),
        );
    }

    #[Test]
    public function itRunsTheCommand(): void
    {
        static::assertSame(
            [SendQueuedEmailsCommand::SUCCESS, 'Usage: contenir-commerce-emails [--container=FILE] [--limit=N]'],
            $this->runBinary('--help'),
        );
    }

    /**
     * The exit code and the first line written.
     *
     * @return array{int, string}
     */
    private function runBinary(string $arg): array
    {
        $bin = dirname(__DIR__, levels: 3) . '/bin/contenir-commerce-emails';
        exec(
            implode(' ', [escapeshellarg(PHP_BINARY), escapeshellarg($bin), escapeshellarg($arg), '2>&1']),
            $lines,
            $code,
        );

        return [$code, $lines[0] ?? ''];
    }
}
