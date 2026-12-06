<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Cart\CartLineProblem;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CartProblemTest extends TestCase
{
    /**
     * @return array<string, array{CartLineProblem, CartProblem}>
     */
    public static function lineProblems(): array
    {
        return [
            'unavailable'      => [CartLineProblem::Unavailable, CartProblem::Unavailable],
            'not enough stock' => [CartLineProblem::NotEnoughStock, CartProblem::NotEnoughStock],
            'too many'         => [CartLineProblem::TooMany, CartProblem::TooMany],
        ];
    }

    /**
     * @return array<string, array{CartProblem, string, int}>
     */
    public static function problems(): array
    {
        return [
            'invalid'          => [CartProblem::Invalid, 'That change to your cart could not be made.', 400],
            'unavailable'      => [CartProblem::Unavailable, 'Sorry, that is no longer available.', 422],
            'not enough stock' => [CartProblem::NotEnoughStock, 'Sorry, there are not that many left.', 422],
            'too many'         => [CartProblem::TooMany, 'That is more than can be ordered at once.', 422],
        ];
    }

    #[Test]
    #[DataProvider('lineProblems')]
    public function aRefusedLineIsShownWithItsOwnProblem(CartLineProblem $lineProblem, CartProblem $expected): void
    {
        static::assertSame($expected, CartProblem::fromLineProblem($lineProblem));
    }

    #[Test]
    #[DataProvider('problems')]
    public function itTellsTheBuyerWhatWentWrongWithAStatus(CartProblem $problem, string $message, int $status): void
    {
        static::assertSame([$message, $status], [$problem->message(), $problem->status()]);
    }
}
