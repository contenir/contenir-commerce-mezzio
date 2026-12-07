<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Handler\CheckoutDetailsHandler;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use Laminas\Escaper\Escaper;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function is_array;
use function sprintf;
use function str_contains;

/**
 * The details step, over a real container and the default template.
 */
#[Group('integration')]
#[Group('handler')]
final class CheckoutDetailsHandlerTest extends TestCase
{
    use CheckoutApplicationTrait;

    #[Test]
    public function aBuyerWithAnEmptyCartIsSentToTheCart(): void
    {
        $response = $this->handle(CheckoutDetailsHandler::class);

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function aFormWithoutAValidCsrfTokenIsShownAgainAndNotKept(): void
    {
        $this->putInCart($this->insertVariant());
        $response = $this->handle(
            CheckoutDetailsHandler::class,
            'POST',
            [...self::details(), 'csrf' => 'forged'],
        );
        $page = (string) $response->getBody();

        static::assertSame(
            [400, true, true, null],
            [
                $response->getStatusCode(),
                str_contains($page, $this->escape(ReviewPage::EXPIRED)),
                str_contains($page, sprintf('name="name" value="%s"', $this->attr('Sam Buyer'))),
                $this->session->get('contenir_commerce_checkout'),
            ],
        );
    }

    #[Test]
    public function aNewBuyerSeesAnEmptyFormWithTheBillingAddressTheSameAsTheDelivery(): void
    {
        $this->putInCart($this->insertVariant());
        $response = $this->handle(CheckoutDetailsHandler::class);
        $page     = (string) $response->getBody();

        static::assertSame(
            [200, 'noindex', 'no-store', true, true, true],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('X-Robots-Tag'),
                $response->getHeaderLine('Cache-Control'),
                str_contains($page, 'name="billing_same" value="1" checked'),
                str_contains($page, 'id="name" name="name" value="" required'),
                str_contains($page, sprintf('name="csrf" value="%s"', (string) $this->session->get('__csrf'))),
            ],
        );
    }

    #[Test]
    public function invalidDetailsShowTheFormAgainWithTheProblemOfEachField(): void
    {
        $this->putInCart($this->insertVariant());
        $response = $this->handle(
            CheckoutDetailsHandler::class,
            'POST',
            [...self::details(), 'email' => 'not an address', 'csrf' => $this->csrfToken()],
        );
        $page = (string) $response->getBody();

        static::assertSame(
            [422, true, true, null],
            [
                $response->getStatusCode(),
                str_contains($page, 'Please enter a valid email address.'),
                str_contains($page, sprintf('name="email" value="%s"', $this->attr('not an address'))),
                $this->session->get('contenir_commerce_checkout'),
            ],
        );
    }

    #[Test]
    public function theCountriesOfTheConfigAreTheOnlyOnesOffered(): void
    {
        $this->putInCart($this->insertVariant());
        $config   = ['contenir_commerce_mezzio' => ['checkout' => ['countries' => ['AU' => 'Australia']]]];
        $response = $this->handle(
            CheckoutDetailsHandler::class,
            'POST',
            [...self::details(), 'delivery_country' => 'NZ', 'csrf' => $this->csrfToken()],
            $config,
        );
        $page = (string) $response->getBody();

        static::assertSame(
            [422, true, true],
            [
                $response->getStatusCode(),
                str_contains($page, '<option value="AU">Australia</option>'),
                str_contains($page, 'We cannot deliver to that country.'),
            ],
        );
    }

    #[Test]
    public function theFormIsFilledWithTheDetailsGivenBefore(): void
    {
        $this->putInCart($this->insertVariant());
        $this->giveDetails(['delivery_name' => 'Pat Receiver']);
        $page = (string) $this->handle(CheckoutDetailsHandler::class)->getBody();

        static::assertSame(
            [true, true],
            [
                str_contains($page, sprintf('name="delivery_name" value="%s"', $this->attr('Pat Receiver'))),
                str_contains($page, sprintf('name="email" value="%s"', $this->attr('sam@example.com'))),
            ],
        );
    }

    #[Test]
    public function validDetailsAreKeptAndTheBuyerGoesOnToTheReview(): void
    {
        $this->putInCart($this->insertVariant());
        $response = $this->handle(
            CheckoutDetailsHandler::class,
            'POST',
            [...self::details(), 'csrf' => $this->csrfToken()],
        );
        $stored = $this->session->get('contenir_commerce_checkout');

        static::assertSame(
            [303, '/checkout/review', 'Sam Buyer', 'AU'],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Location'),
                is_array($stored) && is_array($stored['details']) ? $stored['details']['delivery_name'] : null,
                is_array($stored) && is_array($stored['details']) ? $stored['details']['delivery_country'] : null,
            ],
        );
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
    }

    private function attr(string $value): string
    {
        return (new Escaper())->escapeHtmlAttr($value);
    }

    private function escape(string $text): string
    {
        return (new Escaper())->escapeHtml($text);
    }
}
