<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\DetailsForm;
use Contenir\Commerce\Mezzio\Checkout\RequestBody;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Mezzio\Csrf\CsrfGuardFactoryInterface;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\RetrieveSession;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

use function is_array;

/**
 * The details step: the buyer's contact details, the delivery address and the billing address (see
 * DetailsForm). A POST keeps them in the session and goes on to the review, or shows the form again with the
 * problem of each field; any other method shows the form, filled with the details given before. A buyer with an
 * empty cart is sent to the cart.
 *
 * The template receives "values", each field's value by name; "errors", a sentence for each field that is missing or
 * invalid, by name; "error", a sentence for the whole form or null; "countries", the countries a buyer may choose by
 * code (any when empty); and "csrf", the token the form posts as "csrf".
 *
 * @api
 */
final readonly class CheckoutDetailsHandler implements RequestHandlerInterface
{
    public function __construct(
        private SessionCart $sessionCart,
        private SessionCheckout $checkout,
        private CsrfGuardFactoryInterface $csrf,
        private CheckoutResponses $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * @throws SessionNotInitializedException When SessionMiddleware has not run.
     * @throws RuntimeException When the response body cannot be written.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = RetrieveSession::fromRequest($request);
        if ($this->sessionCart->read($session)->isEmpty()) {
            return $this->responses->redirect($this->options->cartPath);
        }

        $guard = $this->csrf->createGuardFromRequest($request);
        if ('POST' !== $request->getMethod()) {
            $details = $this->checkout->details($session, $this->options->countries);

            return $this->form(
                $details?->toForm() ?? [...DetailsForm::fields(null), 'billing_same' => '1'],
                [],
                null,
                $guard->generateToken(),
            );
        }

        $body = $request->getParsedBody();
        if (! $guard->validateToken(RequestBody::string($body, 'csrf'))) {
            return $this->form(DetailsForm::fields($body), [], ReviewPage::EXPIRED, $guard->generateToken(), 400);
        }

        $details = DetailsForm::read($body, $this->options->countries);
        if (is_array($details)) {
            return $this->form(DetailsForm::fields($body), $details, null, $guard->generateToken(), 422);
        }

        $this->checkout->saveDetails($session, $details);

        return $this->responses->redirect($this->options->reviewPath);
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     *
     * @throws RuntimeException When the response body cannot be written.
     */
    private function form(
        array $values,
        array $errors,
        ?string $error,
        string $csrf,
        int $status = 200,
    ): ResponseInterface {
        return $this->responses->page(
            $this->options->detailsTemplate,
            [
                'values'    => $values,
                'errors'    => $errors,
                'error'     => $error,
                'countries' => $this->options->countries,
                'csrf'      => $csrf,
            ],
            $status,
        );
    }
}
