<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Handler;

use Contenir\Commerce\Mezzio\Cart\Cart;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\PricedCart;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Contenir\Commerce\Money\Money;
use Laminas\Diactoros\ResponseFactory;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CartResponsesTest extends TestCase
{
    #[Test]
    public function thePageRendersTheCartWithItsProblemAndStatus(): void
    {
        $templates = new RecordingTemplates();
        $cart      = new PricedCart(Cart::empty(), [], Money::zero());
        $response  = (new CartResponses($templates, new ResponseFactory(), 'app::basket'))->page(
            $cart,
            CartProblem::Invalid,
        );

        static::assertSame(
            [
                400,
                'text/html; charset=utf-8',
                '<p>the cart</p>',
                'app::basket',
                ['cart' => $cart, 'problem' => CartProblem::Invalid],
            ],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Content-Type'),
                (string) $response->getBody(),
                $templates->name,
                $templates->params,
            ],
        );
    }

    #[Test]
    public function thePageWithoutAProblemIsOkWithTheDefaultTemplate(): void
    {
        $templates = new RecordingTemplates();
        $response  = (new CartResponses($templates, new ResponseFactory()))->page(
            new PricedCart(Cart::empty(), [], Money::zero()),
        );

        static::assertSame([200, 'contenir-commerce::cart'], [$response->getStatusCode(), $templates->name]);
    }

    #[Test]
    public function theRedirectIsASeeOther(): void
    {
        $response = (new CartResponses(new RecordingTemplates(), new ResponseFactory()))->redirect('/cart');

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }
}
