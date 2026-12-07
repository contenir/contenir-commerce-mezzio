<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Handler;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\CheckoutProblem;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Laminas\Diactoros\ResponseFactory;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_slice;

#[Group('unit')]
final class CheckoutResponsesTest extends TestCase
{
    #[Test]
    public function aPageIsNotIndexedNorKeptAndItsTemplateReceivesTheOptions(): void
    {
        $templates = new RecordingTemplates();
        $options   = new CheckoutOptions(cartPath: '/basket');
        $response  = (new CheckoutResponses($templates, new ResponseFactory(), $options))->page(
            'app::review',
            ['cart' => 'the cart'],
            422,
        );

        static::assertSame(
            [
                422,
                'text/html; charset=utf-8',
                'no-store',
                'noindex',
                '<p>the cart</p>',
                'app::review',
                ['cart' => 'the cart', 'options' => $options],
            ],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Content-Type'),
                $response->getHeaderLine('Cache-Control'),
                $response->getHeaderLine('X-Robots-Tag'),
                (string) $response->getBody(),
                $templates->name,
                $templates->params,
            ],
        );
    }

    #[Test]
    public function aPageIsOkByDefault(): void
    {
        $response = (new CheckoutResponses(new RecordingTemplates(), new ResponseFactory()))->page('app::review', []);

        static::assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function theProblemPageNeedsOnlyTheProblem(): void
    {
        $templates = new RecordingTemplates();
        (new CheckoutResponses($templates, new ResponseFactory()))->problem(CheckoutProblem::Unconfirmed);

        static::assertSame(
            ['problem' => CheckoutProblem::Unconfirmed, 'titles' => [], 'country' => null, 'orderRef' => null],
            array_slice((array) $templates->params, offset: 0, length: 4),
        );
    }

    #[Test]
    public function theProblemPageShowsTheProblemWithItsStatus(): void
    {
        $templates = new RecordingTemplates();
        $options   = new CheckoutOptions();
        $response  = (new CheckoutResponses($templates, new ResponseFactory(), $options))->problem(
            CheckoutProblem::Unshippable,
            ['Swan Bay'],
            'US',
            'ORD-1',
        );

        static::assertSame(
            [
                422,
                'contenir-commerce::checkout-problem',
                [
                    'problem'  => CheckoutProblem::Unshippable,
                    'titles'   => ['Swan Bay'],
                    'country'  => 'US',
                    'orderRef' => 'ORD-1',
                    'options'  => $options,
                ],
            ],
            [$response->getStatusCode(), $templates->name, $templates->params],
        );
    }

    #[Test]
    public function theRedirectIsASeeOther(): void
    {
        $response = (new CheckoutResponses(new RecordingTemplates(), new ResponseFactory()))->redirect('/checkout');

        static::assertSame([303, '/checkout'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }
}
