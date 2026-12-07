<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Mezzio\Session\Session;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function strlen;

#[Group('unit')]
final class SessionPaymentTest extends TestCase
{
    #[Test]
    public function anAttemptIsIssuedOnceAndKept(): void
    {
        $session = new Session([]);
        $payment = new SessionPayment('paying');
        $attempt = $payment->attempt($session);

        static::assertSame(
            [32, $attempt, ['paying' => ['attempt' => $attempt]]],
            [strlen($attempt), $payment->attempt($session), $session->toArray()],
        );
    }

    #[Test]
    public function anEmptyOrUntypedValueIsNone(): void
    {
        $session = new Session(['contenir_commerce_payment' => ['completed' => '', 'order' => 7, 'attempt' => '']]);
        $payment = new SessionPayment();

        static::assertSame(
            [null, null, 32],
            [
                $payment->completedAttempt($session),
                $payment->paidOrderRef($session),
                strlen($payment->attempt($session)),
            ],
        );
    }

    #[Test]
    public function aSessionWithoutPaymentsHasNoCompletedAttemptAndNoPaidOrder(): void
    {
        $session = new Session(['contenir_commerce_payment' => 'tampered']);
        $payment = new SessionPayment();

        static::assertSame([null, null], [$payment->completedAttempt($session), $payment->paidOrderRef($session)]);
    }

    #[Test]
    public function completingAnAttemptRecordsItAndItsOrderAndEndsIt(): void
    {
        $session = new Session([]);
        $payment = new SessionPayment();
        $attempt = $payment->attempt($session);
        $payment->complete($session, $attempt, 'ORD-2026-0001');

        static::assertSame(
            [$attempt, 'ORD-2026-0001', false],
            [
                $payment->completedAttempt($session),
                $payment->paidOrderRef($session),
                $attempt === $payment->attempt($session),
            ],
        );
    }

    #[Test]
    public function endingAnAttemptIssuesANewOneNextTime(): void
    {
        $session = new Session([]);
        $payment = new SessionPayment();
        $first   = $payment->attempt($session);
        $payment->end($session);

        static::assertNotSame($first, $payment->attempt($session));
    }

    #[Test]
    public function endingAnAttemptKeepsThePaidOrder(): void
    {
        $session = new Session([]);
        $payment = new SessionPayment();
        $payment->complete($session, 'first', 'ORD-1');
        $payment->attempt($session);
        $payment->end($session);

        static::assertSame(
            ['contenir_commerce_payment' => ['completed' => 'first', 'order' => 'ORD-1']],
            $session->toArray(),
        );
    }
}
