<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Shipping;

use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\DeliveryAddress;
use Contenir\Commerce\Shipping\ShippingOption;
use Contenir\Commerce\Shipping\ShippingRateInterface;
use Override;

/**
 * Ships everything free. The cart page prices without an address, so it is never asked.
 */
final readonly class FreeShipping implements ShippingRateInterface
{
    #[Override]
    public function optionsFor(array $items, DeliveryAddress $address): array
    {
        return [new ShippingOption(ShippingOption::DEFAULT_LABEL, Money::zero())];
    }
}
