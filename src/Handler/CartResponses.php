<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Handler;

use Contenir\Commerce\Cart\PricedCart;
use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * The cart page's responses: the page itself, rendered with the cart template, which search engines are told not to
 * index, and the redirect after a change.
 *
 * @api
 */
final readonly class CartResponses
{
    /**
     * @param non-empty-string $template
     */
    public function __construct(
        private TemplateRendererInterface $templates,
        private ResponseFactoryInterface $responses,
        private string $template = CartOptions::DEFAULT_TEMPLATE,
    ) {}

    /**
     * The cart, with the problem that stopped a change, if any. The template receives "cart", contenir-commerce's PricedCart, and
     * "problem", a CartProblem or null.
     *
     * @throws RuntimeException When the response body cannot be written.
     */
    public function page(PricedCart $cart, ?CartProblem $problem = null): ResponseInterface
    {
        $response = $this->responses
            ->createResponse($problem?->status() ?? 200)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('X-Robots-Tag', 'noindex');
        $response->getBody()->write($this->templates->render($this->template, [
            'cart'    => $cart,
            'problem' => $problem,
        ]));

        return $response;
    }

    /**
     * A 303 to $location, so that reloading the page after a change does not post it again.
     */
    public function redirect(string $location): ResponseInterface
    {
        return $this->responses->createResponse(303)->withHeader('Location', $location);
    }
}
