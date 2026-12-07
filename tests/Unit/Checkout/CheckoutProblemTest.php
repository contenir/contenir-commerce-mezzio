<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CheckoutProblem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CheckoutProblemTest extends TestCase
{
    /**
     * @return array<string, array{CheckoutProblem, string, int}>
     */
    public static function problems(): array
    {
        return [
            'unshippable' => [
                CheckoutProblem::Unshippable,
                'Sorry, we cannot deliver these items to the country you chose.',
                422,
            ],
            'unavailable' => [
                CheckoutProblem::Unavailable,
                'Sorry, these items sold before your payment went through. They have been taken out of your cart, and your card has not been charged.',
                409,
            ],
            'unconfirmed' => [
                CheckoutProblem::Unconfirmed,
                'Sorry, we could not confirm your payment. Please contact us before you try again, quoting your order reference.',
                502,
            ],
        ];
    }

    #[Test]
    #[DataProvider('problems')]
    public function eachProblemHasASentenceAndAStatus(CheckoutProblem $problem, string $message, int $status): void
    {
        static::assertSame([$message, $status], [$problem->message(), $problem->status()]);
    }
}
