<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Handler\PlaceOrderHandler;
use Contenir\Commerce\Mezzio\Handler\ReviewHandler;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Event\ThrowingDispatcher;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use Laminas\Escaper\Escaper;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;

use function array_column;
use function count;
use function str_contains;

/**
 * Paying for the order, over a real container, the default templates and a direct-charge gateway told what to do.
 */
#[Group('integration')]
#[Group('handler')]
final class PlaceOrderHandlerTest extends TestCase
{
    use CheckoutApplicationTrait;

    private const array CARD = [
        'card_name'         => 'S Buyer',
        'card_number'       => '4111 1111 1111 1111',
        'card_expiry_month' => '12',
        'card_expiry_year'  => '2099',
        'card_cvn'          => '123',
    ];

    #[Test]
    public function aBuyerWithAnEmptyCartIsSentToTheCart(): void
    {
        $response = $this->pay('any');

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function aDeclinedCardDeletesThePendingOrderAndShowsTheReviewWithANewAttempt(): void
    {
        $attempt = $this->review($this->insertVariant());
        $this->gateway->declineNext('Insufficient funds');
        $response = $this->pay($attempt);
        $page     = (string) $response->getBody();
        $next     = $this->paymentAttempt();

        static::assertSame(
            [422, true, false, [], true, 0],
            [
                $response->getStatusCode(),
                str_contains($page, 'The card was declined: Insufficient funds'),
                str_contains($page, '4111'),
                $this->orders(),
                null !== $next && $next !== $attempt && str_contains($page, "name=\"attempt\" value=\"{$next}\""),
                $this->lines(),
            ],
        );
    }

    #[Test]
    public function aFailureAfterTheCardMayHaveBeenChargedEndsTheAttemptSoItIsNeverChargedTwice(): void
    {
        $attempt  = $this->review($this->insertVariant(stock: 5));
        $failing  = [EventDispatcherInterface::class => new ThrowingDispatcher()];
        $response = $this->handle(
            PlaceOrderHandler::class,
            'POST',
            [
                ...self::CARD,
                'attempt' => $attempt,
                'csrf'    => $this->csrfToken(),
            ],
            services: $failing,
        );
        $again  = $this->pay($attempt);
        $orders = $this->orders();

        static::assertSame(
            [502, true, 400, 1, ['paid']],
            [
                $response->getStatusCode(),
                str_contains((string) $response->getBody(), "Order reference: {$orders[0]['order_ref']}"),
                $again->getStatusCode(),
                count($this->gateway->charges),
                array_column($orders, 'status'),
            ],
        );
    }

    #[Test]
    public function aFormFromAnOlderReviewChargesNothing(): void
    {
        $this->review($this->insertVariant());
        $response = $this->pay('an-older-attempt');

        static::assertSame(
            [400, true, [], []],
            [
                $response->getStatusCode(),
                str_contains((string) $response->getBody(), (new Escaper())->escapeHtml(ReviewPage::EXPIRED)),
                $this->gateway->charges,
                $this->orders(),
            ],
        );
    }

    #[Test]
    public function aFormSubmittedAgainAfterPayingGoesToTheThankYouPageWithoutChargingAgain(): void
    {
        $attempt = $this->review($this->insertVariant(stock: 5));
        $this->pay($attempt);
        $again = $this->pay($attempt);

        static::assertSame(
            [303, '/checkout/thank-you', 1, 1],
            [
                $again->getStatusCode(),
                $again->getHeaderLine('Location'),
                count($this->gateway->charges),
                count($this->orders()),
            ],
        );
    }

    #[Test]
    public function aFormWithoutAValidCsrfTokenChargesNothing(): void
    {
        $attempt  = $this->review($this->insertVariant());
        $response = $this->handle(PlaceOrderHandler::class, 'POST', [
            ...self::CARD,
            'attempt' => $attempt,
            'csrf'    => 'forged',
        ]);

        static::assertSame([400, [], []], [$response->getStatusCode(), $this->gateway->charges, $this->orders()]);
    }

    #[Test]
    public function aMistypedCardIsShownAgainWithoutCreatingAnOrderOrRepeatingTheCard(): void
    {
        $attempt  = $this->review($this->insertVariant());
        $response = $this->pay($attempt, ['card_number' => '4111 1111']);
        $page     = (string) $response->getBody();

        static::assertSame(
            [422, true, false, [], $attempt],
            [
                $response->getStatusCode(),
                str_contains($page, 'The card number must be 12 to 19 digits.'),
                str_contains($page, '4111'),
                $this->orders(),
                $this->paymentAttempt(),
            ],
        );
    }

    #[Test]
    public function anItemSoldBeforeThePaymentWentThroughIsTakenOutOfTheCartAndNothingIsCharged(): void
    {
        $sold = $this->insertVariant(
            title: 'Swan Bay',
            stock: 1,
        );
        $kept = $this->insertVariant(
            title: 'Headland, Dawn',
            stock: 5,
        );
        $attempt = $this->review($sold);
        $this->putInCart($kept);
        $this->shipping->beforeQuote = function (int $quote) use ($sold): void {
            if (2 !== $quote) {
                return;
            }

            $this->pdo->exec("UPDATE item_variant SET stock = 0 WHERE item_variant_id = {$sold}");
        };
        $response = $this->pay($attempt);
        $page     = (string) $response->getBody();

        static::assertSame(
            [409, true, true, [], [], [['variant' => $kept, 'quantity' => 1]], null],
            [
                $response->getStatusCode(),
                str_contains($page, 'your card has not been charged'),
                str_contains($page, '<li>Swan Bay</li>'),
                $this->gateway->charges,
                $this->orders(),
                $this->session->get('contenir_commerce_cart'),
                $this->paymentAttempt(),
            ],
        );
    }

    #[Test]
    public function anotherCardAfterADeclineIsChargedForANewOrder(): void
    {
        $attempt = $this->review($this->insertVariant(stock: 2));
        $this->gateway->declineNext('Insufficient funds');
        $this->pay($attempt);
        $response = $this->pay((string) $this->paymentAttempt());

        static::assertSame(
            [303, 1, ['paid']],
            [
                $response->getStatusCode(),
                count($this->gateway->charges),
                array_column($this->orders(), 'status'),
            ],
        );
    }

    #[Test]
    public function aPaidOrderEmptiesTheCartAndGoesToTheThankYouPage(): void
    {
        $variant = $this->insertVariant(
            price: 9_000,
            stock: 3,
        );
        $attempt  = $this->review($variant);
        $response = $this->pay($attempt, ['newsletter' => '1']);
        $orders   = $this->orders();

        static::assertSame(
            [
                303,
                '/checkout/thank-you',
                [
                    [
                        'amount'         => 10_500,
                        'reference'      => $orders[0]['order_ref'],
                        'lastFour'       => '1111',
                        'idempotencyKey' => "contenir-commerce-charge-{$orders[0]['order_ref']}-{$attempt}",
                    ],
                ],
                'paid',
                1,
                2,
                null,
                null,
                ['completed' => $attempt, 'order' => $orders[0]['order_ref']],
            ],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Location'),
                $this->gateway->charges,
                $orders[0]['status'],
                $orders[0]['newsletter_opt_in'],
                $this->stock($variant),
                $this->session->get('contenir_commerce_cart'),
                $this->session->get('contenir_commerce_checkout'),
                $this->session->get('contenir_commerce_payment'),
            ],
        );
    }

    #[Test]
    public function aProviderThatDoesNotAnswerKeepsTheOrderAndAsksTheBuyerToGetInTouch(): void
    {
        $variant = $this->insertVariant();
        $attempt = $this->review($variant);
        $this->gateway->failNext();
        $response = $this->pay($attempt);
        $orders   = $this->orders();

        static::assertSame(
            [502, true, true, ['pending'], null, [['variant' => $variant, 'quantity' => 1]]],
            [
                $response->getStatusCode(),
                str_contains((string) $response->getBody(), 'Sorry, we could not confirm your payment.'),
                str_contains((string) $response->getBody(), "Order reference: {$orders[0]['order_ref']}"),
                array_column($orders, 'status'),
                $this->paymentAttempt(),
                $this->session->get('contenir_commerce_cart'),
            ],
        );
    }

    #[Test]
    public function theOrderRecordsTheBuyerTheAddressesAndTheVoucher(): void
    {
        $this->insertVoucher('SAVE10', 1_000);
        $attempt = $this->review(
            $this->insertVariant(price: 9_000),
            [
                'billing_same'      => '',
                'billing_name'      => 'Accounts',
                'billing_address_1' => '2 Ledger Lane',
                'billing_suburb'    => 'Billington',
                'billing_country'   => 'nz',
            ],
            'save10',
        );
        $this->pay($attempt);
        $order = $this->orders()[0];

        static::assertSame(
            ['Sam Buyer', 'sam@example.com', 'AU', 'Accounts', 'NZ', 0, 'SAVE10', 1_000, 9_500],
            [
                $order['customer_name'],
                $order['customer_email'],
                $order['delivery_country'],
                $order['billing_name'],
                $order['billing_country'],
                $order['newsletter_opt_in'],
                $order['voucher_code'],
                $order['discount'],
                $order['total'],
            ],
        );
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
    }

    private function lines(): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) FROM commerce_order_item');

        return false === $statement ? -1 : (int) $statement->fetchColumn();
    }

    /**
     * @param array<string, string> $fields
     */
    private function pay(string $attempt, array $fields = []): ResponseInterface
    {
        return $this->handle(PlaceOrderHandler::class, 'POST', [
            ...self::CARD,
            'attempt' => $attempt,
            'csrf'    => $this->csrfToken(),
            ...$fields,
        ]);
    }

    /**
     * Puts the variant in the cart, gives the details and the voucher code, and shows the review, returning the
     * attempt token its payment form carries.
     *
     * @param array<string, string> $details
     */
    private function review(int $variant, array $details = [], ?string $voucherCode = null): string
    {
        $this->putInCart($variant);
        $this->giveDetails($details);
        if (null !== $voucherCode) {
            $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => $voucherCode, 'csrf' => $this->csrfToken()]);
        }

        $this->handle(ReviewHandler::class);

        return (string) $this->paymentAttempt();
    }

    private function stock(int $variant): mixed
    {
        $statement = $this->pdo->query("SELECT stock FROM item_variant WHERE item_variant_id = {$variant}");

        return false === $statement ? null : $statement->fetchColumn();
    }
}
