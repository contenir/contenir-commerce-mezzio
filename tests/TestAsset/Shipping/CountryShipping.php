<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Shipping;

use Closure;
use Contenir\Commerce\Exception\UnshippableException;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\DeliveryAddress;
use Contenir\Commerce\Order\PurchaseItem;
use Contenir\Commerce\Shipping\ShippingOption;
use Contenir\Commerce\Shipping\ShippingRateInterface;
use Override;

use function array_key_exists;
use function array_map;

/**
 * Ships to the countries it is given, at one charge per order each, and to nowhere else. A test can have it run a
 * step each time it is asked, to stand for another buyer acting between two steps of a checkout.
 */
final class CountryShipping implements ShippingRateInterface
{
    /**
     * Called with the number of the quote, from 1, before each quote.
     *
     * @var (Closure(int): void)|null
     */
    public ?Closure $beforeQuote = null;

    private int $quotes = 0;

    /**
     * @param array<string, int> $charges The charge in cents by two-letter country code.
     */
    public function __construct(
        private readonly array $charges = ['AU' => 1_500, 'NZ' => 2_500],
    ) {}

    #[Override]
    public function optionsFor(array $items, DeliveryAddress $address): array
    {
        if (null !== $this->beforeQuote) {
            ($this->beforeQuote)(++$this->quotes);
        }

        if (! array_key_exists($address->country, $this->charges)) {
            throw UnshippableException::forTitles(
                $address->country,
                array_map(static fn(PurchaseItem $item): string => $item->title, $items),
            );
        }

        return [new ShippingOption(ShippingOption::DEFAULT_LABEL, Money::fromCents($this->charges[$address->country]))];
    }
}
