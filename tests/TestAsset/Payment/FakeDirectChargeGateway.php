<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Payment;

use Contenir\Commerce\Exception\PaymentDeclinedException;
use Contenir\Commerce\Exception\PaymentFailedException;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Payment\DirectCharge;
use Contenir\Commerce\Payment\DirectChargeGatewayInterface;
use Contenir\Commerce\Payment\DirectChargeRequest;
use Contenir\Commerce\Payment\RefundResult;
use Override;
use RuntimeException;
use SensitiveParameter;

use function count;
use function sprintf;

/**
 * A direct-charge gateway that approves every charge unless told to decline or fail the next one. It keeps what a
 * real gateway may keep of a charge, and of the card only its last four digits.
 */
final class FakeDirectChargeGateway implements DirectChargeGatewayInterface
{
    /**
     * @var list<array{amount: int, reference: string, lastFour: string, idempotencyKey: string}>
     */
    public array $charges = [];

    private ?string $declineNext = null;

    private bool $failNext = false;

    #[Override]
    public function charge(#[SensitiveParameter] DirectChargeRequest $request): DirectCharge
    {
        $decline           = $this->declineNext;
        $fail              = $this->failNext;
        $this->declineNext = null;
        $this->failNext    = false;
        if (null !== $decline) {
            throw PaymentDeclinedException::withReason('05', $decline);
        }

        if ($fail) {
            throw PaymentFailedException::fromProvider('charge the card', new RuntimeException('timed out'));
        }

        $this->charges[] = [
            'amount'         => $request->amount->amount,
            'reference'      => $request->reference,
            'lastFour'       => $request->card->lastFour(),
            'idempotencyKey' => $request->idempotencyKey,
        ];

        return new DirectCharge(sprintf('txn_fake_%d', count($this->charges)));
    }

    public function declineNext(string $reason): void
    {
        $this->declineNext = $reason;
    }

    public function failNext(): void
    {
        $this->failNext = true;
    }

    #[Override]
    public function refund(string $chargeId, ?Money $amount = null, ?string $idempotencyKey = null): RefundResult
    {
        return new RefundResult(sprintf('rf_%s', $chargeId), 'succeeded');
    }
}
