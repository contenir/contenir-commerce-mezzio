<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartEditor;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Exception\CartLineRejectedException;
use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Exception\UnshippableException;
use Contenir\Commerce\Exception\VoucherRejectedException;
use Contenir\Commerce\Mezzio\Cart\CartChange;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\RequestBody;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

use function trim;

/**
 * The cart page, over contenir-commerce's cart. A POST changes the cart (see CartChange), checked against the stored
 * variant by contenir-commerce's CartEditor, and redirects back to the page, or shows the cart again with the problem
 * when the change is refused; any other method shows the cart, priced by contenir-commerce's CartPricer. Lines whose
 * variant or item has gone are dropped from the session as the cart is shown.
 *
 * A POST whose "action" is "voucher" enters the voucher code it carries as "voucher_code", or takes it off when it is
 * empty, and redirects back to the page. The code is kept with the checkout (see SessionCheckout), so the review step
 * prices the order with it. The cart is shown priced with the code; a code that cannot be used is forgotten, and the
 * priced cart says why (its voucherProblem).
 *
 * The cart is kept in the request's session, so SessionMiddleware must run before this handler.
 *
 * @api
 */
final readonly class CartHandler implements RequestHandlerInterface
{
    public const string VOUCHER = 'voucher';

    public function __construct(
        private SessionCart $sessionCart,
        private SessionCheckout $checkout,
        private CartEditor $editor,
        private CartPricer $pricer,
        private CartResponses $responses,
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws DbModelException
     * @throws OverflowException When a cart total exceeds the integer range of cents.
     * @throws UnshippableException Never: the cart is priced without a delivery address.
     * @throws VoucherRejectedException Never: a code that cannot be used is reported in the priced cart.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws RuntimeException When the response body cannot be written.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = RetrieveSession::fromRequest($request);
        $body    = $request->getParsedBody();
        if ('POST' === $request->getMethod() && self::VOUCHER === RequestBody::string($body, 'action')) {
            $code = trim(RequestBody::string($body, 'voucher_code'));
            $this->checkout->saveVoucherCode($session, '' === $code ? null : $code);

            return $this->responses->redirect($request->getUri()->getPath());
        }

        $cart    = $this->sessionCart->read($session);
        $changed = 'POST' === $request->getMethod() ? $this->change($cart, $body) : null;
        if ($changed instanceof Cart) {
            $this->sessionCart->write($session, $changed);

            return $this->responses->redirect($request->getUri()->getPath());
        }

        $priced = $this->pricer->price($cart, null, $this->checkout->voucherCode($session));
        if ($priced->cart !== $cart) {
            $this->sessionCart->write($session, $priced->cart);
        }

        if (null !== $priced->voucherProblem) {
            $this->checkout->saveVoucherCode($session, null);
        }

        return $this->responses->page($priced, $changed);
    }

    /**
     * @throws DbModelException
     */
    private function change(Cart $cart, mixed $body): Cart|CartProblem
    {
        $change = CartChange::fromRequestBody($body);
        if (null === $change) {
            return CartProblem::Invalid;
        }

        try {
            return $change->applyTo($cart, $this->editor);
        } catch (CartLineRejectedException $e) {
            return CartProblem::fromLineProblem($e->getProblem());
        }
    }
}
