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
use Contenir\Commerce\Mezzio\Cart\CartChange;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

/**
 * The cart page, over contenir-commerce's cart. A POST changes the cart (see CartChange), checked against the stored
 * variant by contenir-commerce's CartEditor, and redirects back to the page, or shows the cart again with the problem
 * when the change is refused; any other method shows the cart, priced by contenir-commerce's CartPricer. Lines whose
 * variant or item has gone are dropped from the session as the cart is shown.
 *
 * The cart is kept in the request's session, so SessionMiddleware must run before this handler.
 *
 * @api
 */
final readonly class CartHandler implements RequestHandlerInterface
{
    public function __construct(
        private SessionCart $sessionCart,
        private CartEditor $editor,
        private CartPricer $pricer,
        private CartResponses $responses,
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws DbModelException
     * @throws OverflowException When a cart total exceeds the integer range of cents.
     * @throws UnshippableException Never: the cart is priced without a delivery address.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws RuntimeException When the response body cannot be written.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = RetrieveSession::fromRequest($request);
        $cart    = $this->sessionCart->read($session);
        $changed = 'POST' === $request->getMethod() ? $this->change($cart, $request->getParsedBody()) : null;
        if ($changed instanceof Cart) {
            $this->sessionCart->write($session, $changed);

            return $this->responses->redirect($request->getUri()->getPath());
        }

        $priced = $this->pricer->price($cart);
        if ($priced->cart !== $cart) {
            $this->sessionCart->write($session, $priced->cart);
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
