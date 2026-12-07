<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartCheckout;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Exception\ExceptionInterface as CommerceException;
use Contenir\Commerce\Exception\ItemUnavailableException;
use Contenir\Commerce\Exception\PaymentDeclinedException;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\CardForm;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\CheckoutProblem;
use Contenir\Commerce\Mezzio\Checkout\PendingOrders;
use Contenir\Commerce\Mezzio\Checkout\ReadyCheckout;
use Contenir\Commerce\Mezzio\Checkout\RequestBody;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Order\DirectChargeService;
use Contenir\Commerce\Payment\CardDetails;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Mezzio\Csrf\CsrfGuardFactoryInterface;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Random\RandomException;
use RuntimeException;
use SensitiveParameter;
use Throwable;

use function is_string;

/**
 * Places the order and charges the card, through contenir-commerce's DirectChargeService, from the review's payment
 * form: the card fields CardForm reads, "newsletter" ("1" when the buyer asks for news), "csrf", and "attempt", the
 * token the review issued for this attempt to pay.
 *
 * The checkout is checked again first, as the review checks it. A form whose attempt has already paid goes to the
 * thank-you page, so a form submitted twice is charged once; a form from an older review, or with an expired CSRF
 * token, charges nothing and shows the review again. Then:
 *
 * - paid: the cart is emptied, and the buyer goes to the thank-you page;
 * - declined: the pending order is deleted, and the review is shown again with the reason and a new attempt token;
 * - an item sold meanwhile: the pending order is deleted, the item is taken out of the cart, and the problem page
 *   says the card was not charged;
 * - no answer from the provider, or any other failure once the card may have been charged (the order not saved
 *   after the provider approved it, a listener that threw): the order is kept, and the problem page asks the buyer
 *   to contact the shop with its reference before paying again. The attempt ends either way, so a form submitted
 *   again is never charged a second time.
 *
 * The card is read from the request and passed to the gateway, and is never kept, shown again or logged. The session
 * must be locked for the length of a request (as mezzio-session-ext's is, unless it is configured as non-locking),
 * so that a form submitted twice at once is seen as one attempt.
 *
 * @api
 */
final readonly class PlaceOrderHandler implements RequestHandlerInterface
{
    /**
     * @mago-expect lint:excessive-parameter-list One collaborator per concern of paying for a cart.
     */
    public function __construct(
        private ReviewPage $review,
        private SessionCart $sessionCart,
        private SessionCheckout $checkout,
        private SessionPayment $payment,
        private CartCheckout $cartCheckout,
        private DirectChargeService $charges,
        private PendingOrders $pendingOrders,
        private CartPricer $pricer,
        private CsrfGuardFactoryInterface $csrf,
        private CheckoutResponses $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RandomException When no attempt token can be issued.
     * @throws CommerceException When the order cannot be created or charged for a reason the buyer cannot fix.
     * @throws DbModelException
     * @throws RuntimeException When the response body cannot be written.
     * @throws Throwable Database errors, after rolling back.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = RetrieveSession::fromRequest($request);
        $body    = $request->getParsedBody();
        $attempt = RequestBody::string($body, 'attempt');
        if ($this->payment->completedAttempt($session) === $attempt) {
            return $this->responses->redirect($this->options->thankYouPath);
        }

        $ready = $this->review->prepare($session);
        if ($ready instanceof ResponseInterface) {
            return $ready;
        }

        $csrf = $this->csrf->createGuardFromRequest($request)->validateToken(RequestBody::string($body, 'csrf'));
        if (! $csrf || $this->payment->attempt($session) !== $attempt) {
            return $this->review->render($request, $ready, ReviewPage::EXPIRED, 400);
        }

        $card = CardForm::fromRequestBody($body);

        return is_string($card)
            ? $this->review->render($request, $ready, $card, 422)
            : $this->pay($request, $ready, $card, $attempt, '1' === RequestBody::string($body, 'newsletter'));
    }

    /**
     * The cart without the lines that can no longer be bought.
     *
     * @throws CommerceException
     * @throws DbModelException
     */
    private function available(Cart $cart): Cart
    {
        $available = Cart::empty();
        foreach ($this->pricer->price($cart)->availableLines() as $line) {
            $available = $available->withQuantity($line->itemVariantId, $line->quantity);
        }

        return $available;
    }

    /**
     * Creates the pending order and charges the card for it.
     *
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RandomException When no attempt token can be issued.
     * @throws CommerceException When the order cannot be created or charged for a reason the buyer cannot fix.
     * @throws DbModelException
     * @throws RuntimeException When the response body cannot be written.
     * @throws Throwable Database errors, after rolling back.
     */
    private function pay(
        ServerRequestInterface $request,
        ReadyCheckout $ready,
        #[SensitiveParameter]
        CardDetails $card,
        string $attempt,
        bool $newsletterOptIn,
    ): ResponseInterface {
        $session = RetrieveSession::fromRequest($request);
        $order   = $this->cartCheckout->createPendingOrder(
            $ready->cart->cart,
            $ready->details->customer($newsletterOptIn),
            $ready->details->delivery,
            $ready->voucherCode,
        );
        try {
            $this->charges->chargeOrder($order, $card, $attempt);
        } catch (PaymentDeclinedException $e) {
            $this->pendingOrders->delete($order);
            $this->payment->end($session);

            return $this->review->render($request, $ready, $e->getMessage(), 422);
        } catch (ItemUnavailableException $e) {
            $this->pendingOrders->delete($order);
            $this->payment->end($session);
            $this->sessionCart->write($session, $this->available($ready->cart->cart));

            return $this->responses->problem(CheckoutProblem::Unavailable, $e->getTitles());
        } catch (Throwable) {
            $this->payment->end($session);

            return $this->responses->problem(CheckoutProblem::Unconfirmed, orderRef: $order->orderRef);
        }

        $this->sessionCart->write($session, Cart::empty());
        $this->checkout->clear($session);
        $this->payment->complete($session, $attempt, $order->orderRef);

        return $this->responses->redirect($this->options->thankYouPath);
    }
}
