<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Checkout;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CheckoutOptionsTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, string}>
     */
    public static function invalidConfigs(): array
    {
        return [
            'a checkout that is no array'       => [
                ['checkout' => 'yes'],
                'contenir_commerce_mezzio.checkout must be an array',
            ],
            'an empty template'                 => [
                ['checkout' => ['review_template' => '']],
                'contenir_commerce_mezzio.checkout.review_template must be a non-empty string, got string',
            ],
            'a path that is no string'          => [
                ['checkout' => ['pay_path' => 3]],
                'contenir_commerce_mezzio.checkout.pay_path must be a non-empty string, got int',
            ],
            'countries that are no array'       => [
                ['checkout' => ['countries' => 'AU']],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got string',
            ],
            'a country code in lower case'      => [
                ['checkout' => ['countries' => ['au' => 'Australia']]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
            'a country code of three letters'   => [
                ['checkout' => ['countries' => ['AUS' => 'Australia']]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
            'a country code on a longer line'   => [
                ['checkout' => ['countries' => ["AU\n" => 'Australia']]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
            'a country by number'               => [
                ['checkout' => ['countries' => ['Australia']]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
            'a country without a name'          => [
                ['checkout' => ['countries' => ['AU' => '']]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
            'a country whose name is no string' => [
                ['checkout' => ['countries' => ['AU' => true]]],
                'contenir_commerce_mezzio.checkout.countries must be an array of country names by two-letter code, got array',
            ],
        ];
    }

    /**
     * @param array<mixed> $checkout
     */
    #[Test]
    #[DataProvider('invalidConfigs')]
    public function anInvalidSettingIsRefused(array $checkout, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        CheckoutOptions::fromConfig(['contenir_commerce_mezzio' => $checkout]);
    }

    #[Test]
    public function aPackageConfigThatIsNoArrayGivesTheDefaults(): void
    {
        static::assertEquals(
            new CheckoutOptions(),
            CheckoutOptions::fromConfig(['contenir_commerce_mezzio' => 'none']),
        );
    }

    #[Test]
    public function everySettingIsReadFromTheConfig(): void
    {
        $options = CheckoutOptions::fromConfig([
            'contenir_commerce_mezzio' => [
                'checkout' => [
                    'details_template'    => 'app::details',
                    'review_template'     => 'app::review',
                    'problem_template'    => 'app::problem',
                    'thank_you_template'  => 'app::thanks',
                    'cart_path'           => '/basket',
                    'details_path'        => '/order',
                    'review_path'         => '/order/review',
                    'pay_path'            => '/order/pay',
                    'thank_you_path'      => '/order/thanks',
                    'session_key'         => 'order',
                    'payment_session_key' => 'paying',
                    'countries'           => ['AU' => 'Australia', 'NZ' => 'New Zealand'],
                ],
            ],
        ]);

        static::assertEquals(
            new CheckoutOptions(
                'app::details',
                'app::review',
                'app::problem',
                'app::thanks',
                '/basket',
                '/order',
                '/order/review',
                '/order/pay',
                '/order/thanks',
                'order',
                'paying',
                ['AU' => 'Australia', 'NZ' => 'New Zealand'],
            ),
            $options,
        );
    }

    #[Test]
    public function theDefaultsAreThePackageTemplatesAndPaths(): void
    {
        $options = new CheckoutOptions();

        static::assertSame(
            [
                'contenir-commerce::checkout-details',
                'contenir-commerce::checkout-review',
                'contenir-commerce::checkout-problem',
                'contenir-commerce::checkout-thank-you',
                '/cart',
                '/checkout',
                '/checkout/review',
                '/checkout/pay',
                '/checkout/thank-you',
                'contenir_commerce_checkout',
                'contenir_commerce_payment',
                [],
            ],
            [
                $options->detailsTemplate,
                $options->reviewTemplate,
                $options->problemTemplate,
                $options->thankYouTemplate,
                $options->cartPath,
                $options->detailsPath,
                $options->reviewPath,
                $options->payPath,
                $options->thankYouPath,
                $options->sessionKey,
                $options->paymentSessionKey,
                $options->countries,
            ],
        );
    }

    #[Test]
    public function withoutConfigTheDefaultsHold(): void
    {
        static::assertEquals(new CheckoutOptions(), CheckoutOptions::fromConfig([]));
    }
}
