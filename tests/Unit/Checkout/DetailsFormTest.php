<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CheckoutDetails;
use Contenir\Commerce\Mezzio\Checkout\DetailsForm;
use Contenir\Commerce\Order\BillingAddress;
use Contenir\Commerce\Order\DeliveryAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_fill_keys;

#[Group('unit')]
final class DetailsFormTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function invalidForms(): array
    {
        return [
            'nothing given'                  => [
                ['billing_same' => '1'],
                [
                    'name'               => 'Please enter your name.',
                    'email'              => 'Please enter your email address.',
                    'delivery_address_1' => 'Please enter the delivery address.',
                    'delivery_suburb'    => 'Please enter the suburb or town.',
                    'delivery_country'   => 'Please choose the country.',
                ],
            ],
            'blanks only'                    => [
                [...self::valid(), 'name' => '   '],
                ['name' => 'Please enter your name.'],
            ],
            'a field that is no string'      => [
                [...self::valid(), 'delivery_suburb' => ['Exampleton']],
                ['delivery_suburb' => 'Please enter the suburb or town.'],
            ],
            'an invalid email address'       => [
                [...self::valid(), 'email' => 'sam at example'],
                ['email' => 'Please enter a valid email address.'],
            ],
            'a country of three letters'     => [
                [...self::valid(), 'delivery_country' => 'AUS'],
                ['delivery_country' => 'We cannot deliver to that country.'],
            ],
            'a country on a longer line'     => [
                [...self::valid(), 'delivery_country' => "AU\nNZ"],
                ['delivery_country' => 'We cannot deliver to that country.'],
            ],
            'a billing address left out'     => [
                [...self::valid(), 'billing_same' => ''],
                [
                    'billing_name'      => 'Please enter the name to bill.',
                    'billing_address_1' => 'Please enter the billing address.',
                    'billing_suburb'    => 'Please enter the billing suburb or town.',
                    'billing_country'   => 'Please choose the billing country.',
                ],
            ],
            'no name with a billing address' => [
                [...self::valid(), ...self::billing(), 'name' => ''],
                ['name' => 'Please enter your name.'],
            ],
            'two invalid countries'          => [
                [...self::valid(), ...self::billing(), 'delivery_country' => 'A1', 'billing_country' => 'B2'],
                [
                    'delivery_country' => 'We cannot deliver to that country.',
                    'billing_country'  => 'We cannot deliver to that country.',
                ],
            ],
            'an invalid billing country'     => [
                [...self::valid(), ...self::billing(), 'billing_country' => '12'],
                ['billing_country' => 'We cannot deliver to that country.'],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function billing(): array
    {
        return [
            'billing_same'      => '',
            'billing_name'      => ' Accounts ',
            'billing_address_1' => ' 2 Ledger Lane ',
            'billing_suburb'    => ' Billington ',
            'billing_country'   => ' nz ',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function valid(): array
    {
        return [
            'name'               => 'Sam Buyer',
            'email'              => 'sam@example.com',
            'phone'              => '',
            'notes'              => '',
            'delivery_name'      => '',
            'delivery_address_1' => '1 Example Street',
            'delivery_address_2' => '',
            'delivery_suburb'    => 'Exampleton',
            'delivery_state'     => '',
            'delivery_postcode'  => '',
            'delivery_country'   => 'au',
            'billing_same'       => '1',
        ];
    }

    /**
     * @param array<string, mixed>  $form
     * @param array<string, string> $errors
     */
    #[Test]
    #[DataProvider('invalidForms')]
    public function anInvalidFormGivesTheProblemOfEachField(array $form, array $errors): void
    {
        static::assertSame($errors, DetailsForm::read($form));
    }

    #[Test]
    public function aValidFormGivesTheDetails(): void
    {
        static::assertEquals(
            new CheckoutDetails(
                'Sam Buyer',
                'sam@example.com',
                null,
                null,
                new DeliveryAddress('Sam Buyer', '1 Example Street', null, 'Exampleton', null, null, 'AU'),
            ),
            DetailsForm::read(self::valid()),
        );
    }

    #[Test]
    public function everyFieldIsTrimmed(): void
    {
        static::assertEquals(
            new CheckoutDetails(
                'Sam Buyer',
                'sam@example.com',
                '0400',
                'Leave at the door',
                new DeliveryAddress('Pat', '1 Example Street', 'Unit 2', 'Exampleton', 'VIC', '3000', 'AU'),
                new BillingAddress('Accounts', '2 Ledger Lane', null, 'Billington', null, null, 'NZ'),
            ),
            DetailsForm::read([
                ...self::valid(),
                'phone'              => ' 0400 ',
                'notes'              => ' Leave at the door ',
                'delivery_name'      => ' Pat ',
                'delivery_address_2' => ' Unit 2 ',
                'delivery_state'     => ' VIC ',
                'delivery_postcode'  => ' 3000 ',
                'email'              => ' sam@example.com ',
                ...self::billing(),
            ]),
        );
    }

    #[Test]
    public function theCountriesGivenAreTheOnlyOnesAccepted(): void
    {
        static::assertSame(
            [true, ['delivery_country' => 'We cannot deliver to that country.']],
            [
                DetailsForm::read(self::valid(), ['AU' => 'Australia']) instanceof CheckoutDetails,
                DetailsForm::read([...self::valid(), 'delivery_country' => 'NZ'], ['AU' => 'Australia']),
            ],
        );
    }

    #[Test]
    public function theFieldsLeaveOutWhatTheFormDoesNotHave(): void
    {
        static::assertSame(
            [...array_fill_keys(DetailsForm::FIELDS, value: ''), 'name' => 'Sam'],
            DetailsForm::fields(['name' => ' Sam ', 'card_number' => '4111111111111111']),
        );
    }

    #[Test]
    public function theFieldsOfABodyThatIsNoArrayAreEmpty(): void
    {
        static::assertSame(array_fill_keys(DetailsForm::FIELDS, value: ''), DetailsForm::fields('name=Sam'));
    }
}
