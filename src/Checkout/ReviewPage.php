<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Cart\PricedCart;
use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Exception\UnshippableException;
use Contenir\Commerce\Exception\VoucherRejectedException;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Mezzio\Csrf\CsrfGuardFactoryInterface;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Mezzio\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Random\RandomException;
use RuntimeException;

/**
 * The review step: the cart priced for the delivery address, with its shipping charge, the voucher's discount and
 * the tax, and the form that pays for it. Shown by ReviewHandler, and again by PlaceOrderHandler when a payment
 * does not go through.
 *
 * A buyer who cannot pay yet is sent back: to the cart when it is empty or a line can no longer be bought (the cart
 * marks it), to the details step when they have given none, and to the problem page when an item cannot be shipped
 * to the delivery country.
 *
 * @api
 */
final readonly class ReviewPage
{
    public const string EXPIRED = 'Your session timed out. Please check your order and try again.';

    /**
     * @mago-expect lint:excessive-parameter-list One collaborator per part of the review.
     */
    public function __construct(
        private SessionCart $sessionCart,
        private SessionCheckout $checkout,
        private SessionPayment $payment,
        private CartPricer $pricer,
        private CsrfGuardFactoryInterface $csrf,
        private CheckoutResponses $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * The checkout, ready to be paid for, or the response that sends the buyer back. A voucher code that can no
     * longer be used is forgotten, and the review says why.
     *
     * @throws DbModelException
     * @throws OverflowException When a total exceeds the integer range of cents.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws VoucherRejectedException Never: a code that cannot be used is reported in the priced cart.
     * @throws RuntimeException When the response body cannot be written.
     */
    public function prepare(SessionInterface $session): ReadyCheckout|ResponseInterface
    {
        $cart = $this->sessionCart->read($session);
        if ($cart->isEmpty()) {
            return $this->responses->redirect($this->options->cartPath);
        }

        $details = $this->checkout->details($session, $this->options->countries);
        if (null === $details) {
            return $this->responses->redirect($this->options->detailsPath);
        }

        return $this->ready($session, $cart, $details);
    }

    /**
     * The review of a checkout ready to be paid for, with a problem for the buyer, if any. The template receives
     * "cart", contenir-commerce's PricedCart; "details", the CheckoutDetails; "voucherCode"; "error", a sentence for
     * the buyer or null; "csrf", the token every form posts as "csrf"; and "attempt", the token the payment form posts
     * as "attempt".
     *
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RandomException When no attempt token can be issued.
     * @throws RuntimeException When the response body cannot be written.
     */
    public function render(
        ServerRequestInterface $request,
        ReadyCheckout $checkout,
        ?string $error = null,
        int $status = 200,
    ): ResponseInterface {
        $session = RetrieveSession::fromRequest($request);

        return $this->responses->page(
            $this->options->reviewTemplate,
            [
                'cart'        => $checkout->cart,
                'details'     => $checkout->details,
                'voucherCode' => $checkout->voucherCode,
                'error'       => $error ?? $checkout->voucherProblem,
                'csrf'        => $this->csrf->createGuardFromRequest($request)->generateToken(),
                'attempt'     => $this->payment->attempt($session),
            ],
            $status,
        );
    }

    /**
     * The review, or the response that sends the buyer back.
     *
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RandomException When no attempt token can be issued.
     * @throws DbModelException
     * @throws OverflowException When a total exceeds the integer range of cents.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws VoucherRejectedException Never: a code that cannot be used is reported in the priced cart.
     * @throws RuntimeException When the response body cannot be written.
     */
    public function show(ServerRequestInterface $request, ?string $error = null, int $status = 200): ResponseInterface
    {
        $checkout = $this->prepare(RetrieveSession::fromRequest($request));

        return $checkout instanceof ReadyCheckout ? $this->render($request, $checkout, $error, $status) : $checkout;
    }

    /**
     * The cart priced for the delivery address with the voucher code, or the problem page when an item cannot be
     * shipped there.
     *
     * @throws DbModelException
     * @throws OverflowException When a total exceeds the integer range of cents.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws VoucherRejectedException Never: a code that cannot be used is reported in the priced cart.
     * @throws RuntimeException When the response body cannot be written.
     */
    private function price(
        SessionInterface $session,
        Cart $cart,
        CheckoutDetails $details,
    ): PricedCart|ResponseInterface {
        try {
            return $this->pricer->price($cart, $details->delivery, $this->checkout->voucherCode($session));
        } catch (UnshippableException $e) {
            return $this->responses->problem(CheckoutProblem::Unshippable, $e->getTitles(), $e->getCountry());
        }
    }

    /**
     * The checkout, with the voucher code applied, or, when it can no longer be used, without it and with the reason;
     * or the response that sends the buyer back. Lines whose variant or item has gone are dropped from the session.
     *
     * @throws DbModelException
     * @throws OverflowException When a total exceeds the integer range of cents.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws VoucherRejectedException Never: a code that cannot be used is reported in the priced cart.
     * @throws RuntimeException When the response body cannot be written.
     */
    private function ready(
        SessionInterface $session,
        Cart $cart,
        CheckoutDetails $details,
    ): ReadyCheckout|ResponseInterface {
        $priced = $this->price($session, $cart, $details);
        if ($priced instanceof ResponseInterface) {
            return $priced;
        }

        if ($priced->cart !== $cart) {
            $this->sessionCart->write($session, $priced->cart);
        }

        if ($priced->isEmpty() || $priced->hasUnavailable()) {
            return $this->responses->redirect($this->options->cartPath);
        }

        if (null === $priced->voucherProblem) {
            return new ReadyCheckout($priced, $details, $priced->totals->voucher?->code);
        }

        $this->checkout->saveVoucherCode($session, null);

        return new ReadyCheckout($priced, $details, null, $priced->voucherProblem->message());
    }
}
