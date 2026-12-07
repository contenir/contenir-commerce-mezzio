<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Exception\OrderNotFoundException;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

/**
 * The thank-you page for the order the buyer has just paid for, which the session names: an order is never shown
 * from a reference in the URL. A buyer with no paid order in their session is sent to the cart.
 *
 * The template receives "order", contenir-commerce's AbstractOrderEntity, and "lines", its order lines.
 *
 * @api
 */
final readonly class ThankYouHandler implements RequestHandlerInterface
{
    public function __construct(
        private SessionPayment $payment,
        private OrderRepository $orders,
        private OrderItemRepository $orderItems,
        private CheckoutResponses $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws OrderNotFoundException Never: the order is read from the database.
     * @throws DbModelException
     * @throws RuntimeException When the response body cannot be written.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $orderRef = $this->payment->paidOrderRef(RetrieveSession::fromRequest($request));
        $order    = null === $orderRef ? null : $this->orders->findOneByOrderRef($orderRef);
        if (null === $order) {
            return $this->responses->redirect($this->options->cartPath);
        }

        return $this->responses->page($this->options->thankYouTemplate, [
            'order' => $order,
            'lines' => $this->orderItems->findByOrderId($order->getId()),
        ]);
    }
}
