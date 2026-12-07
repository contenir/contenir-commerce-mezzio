<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\CheckoutProblem;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * The checkout's responses: its pages, which search engines are told not to index and browsers not to keep, and the
 * redirects between its steps. Every template receives "options", the CheckoutOptions, for the paths of the steps.
 *
 * @api
 */
final readonly class CheckoutResponses
{
    public function __construct(
        private TemplateRendererInterface $templates,
        private ResponseFactoryInterface $responses,
        private CheckoutOptions $options = new CheckoutOptions(),
    ) {}

    /**
     * @param non-empty-string     $template
     * @param array<string, mixed> $params
     *
     * @throws RuntimeException When the response body cannot be written.
     */
    public function page(string $template, array $params, int $status = 200): ResponseInterface
    {
        $response = $this->responses
            ->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex');
        $response->getBody()->write($this->templates->render($template, [...$params, 'options' => $this->options]));

        return $response;
    }

    /**
     * The problem page. The template receives "problem", the CheckoutProblem, "titles", the items concerned,
     * "country", the delivery country of an unshippable order, and "orderRef", the order whose payment is unconfirmed.
     *
     * @param list<string> $titles
     *
     * @throws RuntimeException When the response body cannot be written.
     */
    public function problem(
        CheckoutProblem $problem,
        array $titles = [],
        ?string $country = null,
        ?string $orderRef = null,
    ): ResponseInterface {
        return $this->page(
            $this->options->problemTemplate,
            [
                'problem'  => $problem,
                'titles'   => $titles,
                'country'  => $country,
                'orderRef' => $orderRef,
            ],
            $problem->status(),
        );
    }

    /**
     * A 303 to $location, so that reloading the page does not post the form again.
     */
    public function redirect(string $location): ResponseInterface
    {
        return $this->responses->createResponse(303)->withHeader('Location', $location);
    }
}
