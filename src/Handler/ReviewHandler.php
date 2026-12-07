<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\RequestBody;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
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

use function trim;

/**
 * The review step (see ReviewPage). A POST enters the voucher code it carries as "voucher_code", or takes it off
 * when it is empty, and shows the review again, which says why a code cannot be used; any other method shows the
 * review. The payment form posts to PlaceOrderHandler.
 *
 * @api
 */
final readonly class ReviewHandler implements RequestHandlerInterface
{
    public function __construct(
        private ReviewPage $review,
        private SessionCheckout $checkout,
        private CsrfGuardFactoryInterface $csrf,
        private CheckoutResponses $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RandomException When no attempt token can be issued.
     * @throws DbModelException
     * @throws OverflowException When a total exceeds the integer range of cents.
     * @throws InvalidArgumentException When a stored price is negative.
     * @throws RuntimeException When the response body cannot be written.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ('POST' !== $request->getMethod()) {
            return $this->review->show($request);
        }

        $body = $request->getParsedBody();
        if (! $this->csrf->createGuardFromRequest($request)->validateToken(RequestBody::string($body, 'csrf'))) {
            return $this->review->show($request, ReviewPage::EXPIRED, 400);
        }

        $code = trim(RequestBody::string($body, 'voucher_code'));
        $this->checkout->saveVoucherCode(RetrieveSession::fromRequest($request), '' === $code ? null : $code);

        return $this->responses->redirect($this->options->reviewPath);
    }
}
