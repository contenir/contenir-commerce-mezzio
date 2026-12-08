<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Email;

use Contenir\Commerce\Mezzio\Email\QueuedEmailsSent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class QueuedEmailsSentTest extends TestCase
{
    /**
     * @return array<string, array{bool|null, array{int, int, int}}>
     */
    public static function outcomeProvider(): array
    {
        return [
            'sent'                 => [true, [4, 2, 1]],
            'failed'               => [false, [3, 3, 1]],
            'no order to send for' => [null, [3, 2, 2]],
        ];
    }

    #[Test]
    public function aRunStartsWithNothingCounted(): void
    {
        $report = new QueuedEmailsSent();

        static::assertSame([0, 0, 0], [$report->sent, $report->failed, $report->missing]);
    }

    #[DataProvider('outcomeProvider')]
    #[Test]
    public function eachEmailIsCountedByWhatBecameOfIt(?bool $sent, array $expected): void
    {
        $report = (new QueuedEmailsSent(3, 2, 1))->add($sent);

        static::assertSame($expected, [$report->sent, $report->failed, $report->missing]);
    }
}
