<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CheckoutDetails;
use Contenir\Commerce\Order\BillingAddress;
use Contenir\Commerce\Order\CustomerDetails;
use Contenir\Commerce\Order\DeliveryAddress;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CheckoutDetailsTest extends TestCase
{
    private static function details(?BillingAddress $billing): CheckoutDetails
    {
        return new CheckoutDetails(
            'Sam Buyer',
            'sam@example.com',
            '0400',
            'Leave at the door',
            new DeliveryAddress('Pat', '1 Example Street', 'Unit 2', 'Exampleton', 'VIC', '3000', 'AU'),
            $billing,
        );
    }

    #[Test]
    public function aBlankDeliveryNameIsTheBuyers(): void
    {
        $details = CheckoutDetails::fromForm([...self::details(null)->toForm(), 'delivery_name' => '']);

        static::assertSame('Sam Buyer', $details->delivery->name);
    }

    #[Test]
    public function theDetailsBecomeTheBuyerOfTheOrder(): void
    {
        $billing = new BillingAddress('Accounts', '2 Ledger Lane', null, 'Billington', null, null, 'NZ');

        static::assertEquals(
            new CustomerDetails('Sam Buyer', 'sam@example.com', '0400', 'Leave at the door', $billing, true),
            self::details($billing)->customer(true),
        );
    }

    #[Test]
    public function theDetailsGoBackIntoTheFormAsTheyCameOut(): void
    {
        $details = self::details(
            new BillingAddress('Accounts', '2 Ledger Lane', 'Floor 3', 'Billington', 'Akl', '1010', 'NZ'),
        );

        static::assertEquals($details, CheckoutDetails::fromForm($details->toForm()));
    }

    #[Test]
    public function theFormOfDetailsWithoutABillingAddressSaysTheDeliveryAddressIsBilled(): void
    {
        static::assertSame(
            [
                'name'               => 'Sam Buyer',
                'email'              => 'sam@example.com',
                'phone'              => '',
                'notes'              => '',
                'delivery_name'      => 'Pat',
                'delivery_address_1' => '1 Example Street',
                'delivery_address_2' => '',
                'delivery_suburb'    => 'Exampleton',
                'delivery_state'     => '',
                'delivery_postcode'  => '',
                'delivery_country'   => 'AU',
                'billing_same'       => '1',
                'billing_name'       => '',
                'billing_address_1'  => '',
                'billing_address_2'  => '',
                'billing_suburb'     => '',
                'billing_state'      => '',
                'billing_postcode'   => '',
                'billing_country'    => '',
            ],
            (new CheckoutDetails(
                'Sam Buyer',
                'sam@example.com',
                null,
                null,
                new DeliveryAddress('Pat', '1 Example Street', null, 'Exampleton', null, null, 'AU'),
            ))->toForm(),
        );
    }
}
