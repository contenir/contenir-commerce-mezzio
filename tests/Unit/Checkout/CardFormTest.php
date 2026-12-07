<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CardForm;
use Contenir\Commerce\Payment\CardDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CardFormTest extends TestCase
{
    private const array CARD = [
        'card_name'         => 'S Buyer',
        'card_number'       => '4111 1111 1111 1234',
        'card_expiry_month' => '7',
        'card_expiry_year'  => '2031',
        'card_cvn'          => '123',
    ];

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidCards(): array
    {
        $expiry = 'Please enter the card\'s expiry month and year.';

        return [
            'no expiry month'              => [[...self::CARD, 'card_expiry_month' => ''], $expiry],
            'an expiry month of 3 digits'  => [[...self::CARD, 'card_expiry_month' => '007'], $expiry],
            'an expiry month in words'     => [[...self::CARD, 'card_expiry_month' => 'July'], $expiry],
            'an expiry month on two lines' => [[...self::CARD, 'card_expiry_month' => "7\n"], $expiry],
            'a two-digit expiry year'      => [[...self::CARD, 'card_expiry_year' => '31'], $expiry],
            'an expiry year on two lines'  => [[...self::CARD, 'card_expiry_year' => "2031\n"], $expiry],
            'an expiry year of 5 digits'   => [[...self::CARD, 'card_expiry_year' => '20311'], $expiry],
            'an expiry month of 13'        => [
                [...self::CARD, 'card_expiry_month' => '13'],
                'The expiry month must be 1 to 12.',
            ],
            'a short number'               => [
                [...self::CARD, 'card_number' => '4111 1111'],
                'The card number must be 12 to 19 digits.',
            ],
            'no name'                      => [[...self::CARD, 'card_name' => ' '], 'The cardholder name is required.'],
            'a number that is no string'   => [
                [...self::CARD, 'card_number' => 4_111_111_111_111_234],
                'The card number must be 12 to 19 digits.',
            ],
        ];
    }

    #[Test]
    public function aBodyThatIsNoArrayHasNoCard(): void
    {
        static::assertSame('Please enter the card\'s expiry month and year.', CardForm::fromRequestBody(null));
    }

    /**
     * @param array<string, mixed> $body
     */
    #[Test]
    #[DataProvider('invalidCards')]
    public function anInvalidFieldIsNamedWithoutWhatWasTyped(array $body, string $message): void
    {
        static::assertSame($message, CardForm::fromRequestBody($body));
    }

    #[Test]
    public function aTwoDigitExpiryMonthIsRead(): void
    {
        $card = CardForm::fromRequestBody([...self::CARD, 'card_expiry_month' => '07']);

        static::assertSame(7, $card instanceof CardDetails ? $card->expiryMonth() : null);
    }

    #[Test]
    public function aValidFormGivesTheCard(): void
    {
        $card = CardForm::fromRequestBody(self::CARD);

        static::assertSame(
            ['S Buyer', '4111111111111234', 7, 2031, '123'],
            $card instanceof CardDetails
                ? [$card->holderName(), $card->number(), $card->expiryMonth(), $card->expiryYear(), $card->cvn()]
                : [],
        );
    }
}
