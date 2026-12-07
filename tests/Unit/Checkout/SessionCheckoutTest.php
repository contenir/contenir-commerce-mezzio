<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CheckoutDetails;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Order\DeliveryAddress;
use Mezzio\Session\Session;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class SessionCheckoutTest extends TestCase
{
    private static function details(): CheckoutDetails
    {
        return new CheckoutDetails(
            'Sam Buyer',
            'sam@example.com',
            null,
            null,
            new DeliveryAddress('Sam Buyer', '1 Example Street', null, 'Exampleton', null, null, 'AU'),
        );
    }

    #[Test]
    public function aSessionWithoutTheCheckoutHasNoDetailsAndNoVoucherCode(): void
    {
        $session  = new Session(['contenir_commerce_checkout' => 'tampered']);
        $checkout = new SessionCheckout();

        static::assertSame([null, null], [$checkout->details($session), $checkout->voucherCode($session)]);
    }

    #[Test]
    public function aVoucherCodeThatIsNoStringIsNone(): void
    {
        static::assertNull((new SessionCheckout())->voucherCode(new Session(['contenir_commerce_checkout' => [
            'voucher' => 10,
        ]])));
    }

    #[Test]
    public function clearingForgetsEverything(): void
    {
        $session  = new Session(['other' => 1]);
        $checkout = new SessionCheckout();
        $checkout->saveVoucherCode($session, 'SAVE10');
        $checkout->clear($session);

        static::assertSame(['other' => 1], $session->toArray());
    }

    #[Test]
    public function detailsForACountryNoLongerOfferedAreNotRead(): void
    {
        $session  = new Session([]);
        $checkout = new SessionCheckout();
        $checkout->saveDetails($session, self::details());

        static::assertNull($checkout->details($session, ['NZ' => 'New Zealand']));
    }

    #[Test]
    public function theDetailsAreKeptAsTheFormsFields(): void
    {
        $session = new Session([]);
        $details = self::details();
        (new SessionCheckout('checkout'))->saveDetails($session, $details);

        static::assertSame(['checkout' => ['details' => $details->toForm()]], $session->toArray());
    }

    #[Test]
    public function theDetailsKeptAreReadBack(): void
    {
        $session  = new Session([]);
        $checkout = new SessionCheckout();
        $checkout->saveDetails($session, self::details());

        static::assertEquals(self::details(), $checkout->details($session));
    }

    #[Test]
    public function theVoucherCodeIsKeptBesideTheDetails(): void
    {
        $session  = new Session([]);
        $checkout = new SessionCheckout();
        $checkout->saveDetails($session, self::details());
        $checkout->saveVoucherCode($session, 'SAVE10');

        static::assertSame(['SAVE10', true], [$checkout->voucherCode($session), null !== $checkout->details($session)]);
    }
}
