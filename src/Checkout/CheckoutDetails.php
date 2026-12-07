<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Order\BillingAddress;
use Contenir\Commerce\Order\CustomerDetails;
use Contenir\Commerce\Order\DeliveryAddress;

/**
 * What the buyer gives on the details step: who they are, where the order is delivered, and the address to bill
 * when it is not the delivery address. Read from the details form by DetailsForm, kept in the session as the same
 * fields, and turned into contenir-commerce's CustomerDetails and DeliveryAddress when the order is placed.
 *
 * @api
 *
 * @mago-expect lint:cyclomatic-complexity One fallback per optional field of the form; each method is one mapping.
 */
final readonly class CheckoutDetails
{
    /**
     * @param BillingAddress|null $billing The address to bill; null when it is the delivery address.
     *
     * @mago-expect lint:excessive-parameter-list One parameter per part of the buyer's details.
     */
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $notes,
        public DeliveryAddress $delivery,
        public ?BillingAddress $billing = null,
    ) {}

    /**
     * The details in a form that DetailsForm has checked.
     *
     * @param array<string, string> $form The form's fields, by name.
     *
     * @throws InvalidArgumentException When a required field is empty, or a country is not two letters.
     */
    public static function fromForm(array $form): self
    {
        $field = static fn(string $name): string => $form[$name] ?? '';

        return new self(
            $field('name'),
            $field('email'),
            '' === $field('phone') ? null : $field('phone'),
            '' === $field('notes') ? null : $field('notes'),
            new DeliveryAddress(
                '' === $field('delivery_name') ? $field('name') : $field('delivery_name'),
                $field('delivery_address_1'),
                $field('delivery_address_2'),
                $field('delivery_suburb'),
                $field('delivery_state'),
                $field('delivery_postcode'),
                $field('delivery_country'),
            ),
            '1' === $field('billing_same')
                ? null
                : new BillingAddress(
                    $field('billing_name'),
                    $field('billing_address_1'),
                    $field('billing_address_2'),
                    $field('billing_suburb'),
                    $field('billing_state'),
                    $field('billing_postcode'),
                    $field('billing_country'),
                ),
        );
    }

    /**
     * contenir-commerce's buyer for the order, with the billing address and the buyer's choice about the newsletter.
     */
    public function customer(bool $newsletterOptIn): CustomerDetails
    {
        return new CustomerDetails(
            $this->name,
            $this->email,
            $this->phone,
            $this->notes,
            $this->billing,
            $newsletterOptIn,
        );
    }

    /**
     * The details as the form's fields, to fill the form again and to keep in the session.
     *
     * @return array<string, string>
     */
    public function toForm(): array
    {
        return [
            'name'               => $this->name,
            'email'              => $this->email,
            'phone'              => $this->phone ?? '',
            'notes'              => $this->notes ?? '',
            'delivery_name'      => $this->delivery->name,
            'delivery_address_1' => $this->delivery->addressLine1,
            'delivery_address_2' => $this->delivery->addressLine2 ?? '',
            'delivery_suburb'    => $this->delivery->suburb,
            'delivery_state'     => $this->delivery->state ?? '',
            'delivery_postcode'  => $this->delivery->postcode ?? '',
            'delivery_country'   => $this->delivery->country,
            'billing_same'       => null === $this->billing ? '1' : '',
            'billing_name'       => $this->billing->name ?? '',
            'billing_address_1'  => $this->billing->addressLine1 ?? '',
            'billing_address_2'  => $this->billing->addressLine2 ?? '',
            'billing_suburb'     => $this->billing->suburb ?? '',
            'billing_state'      => $this->billing->state ?? '',
            'billing_postcode'   => $this->billing->postcode ?? '',
            'billing_country'    => $this->billing->country ?? '',
        ];
    }
}
