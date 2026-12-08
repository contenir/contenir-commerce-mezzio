# contenir/contenir-commerce-mezzio

[![Continuous Integration](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/contenir/contenir-commerce-mezzio/graph/badge.svg)](https://codecov.io/gh/contenir/contenir-commerce-mezzio)

The Mezzio adapter for [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce): the web layer of a
Contenir shop. contenir-commerce holds the rules (items and variants, money, orders and payments) and has no web
plumbing of its own; this package gives a Mezzio site the handlers, session storage and default templates on top of
it, which the site overrides where it needs its own.

The package is new and has no release yet. It has the cart, a checkout that charges the card directly through
contenir-commerce's direct-charge gateway, and the order emails; the hosted-checkout (Stripe) handlers and the payment
webhook are to follow.

## Requirements

- PHP 8.3, 8.4 or 8.5
- [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce) 2.0 with its cart, and its
  `ConfigProvider` in the site's config. The cart is not in a tagged release yet, so this package requires
  `2.0.x-dev` (contenir-commerce's `main`); the constraint becomes `^2.0` once contenir-commerce is tagged. See its
  README for the stability flags a site needs
- [mezzio-session](https://docs.mezzio.dev/mezzio-session/) with a persistence adapter, such as
  mezzio-session-ext, and its `SessionMiddleware` piped before the cart
- mezzio-template 2.10 or 3, with a renderer for the default template (laminas-view, through
  mezzio-laminasviewrenderer)
- A PSR-17 response factory in the container (laminas-diactoros's `ConfigProvider` registers one)
- [contenir-mail](https://github.com/contenir/contenir-mail) 0.4 for the order emails, with a
  `Contenir\Mail\Transport\TransportInterface` service (its `ConfigProvider` builds one from `mail.transport`), and a
  PSR-14 event dispatcher with a listener provider, registered as contenir-commerce's `EventDispatcherInterface`
- [mezzio-csrf](https://docs.mezzio.dev/mezzio-csrf/) for the checkout's forms; its `ConfigProvider` registers the
  `CsrfGuardFactoryInterface` the handlers use (the session guard when it is left out)

## Install

```bash
composer require contenir/contenir-commerce-mezzio
```

laminas-component-installer adds `Contenir\Commerce\Mezzio\ConfigProvider` to `config/config.php`.

## The cart

The cart is contenir-commerce's framework-free `Cart` (see its [docs/cart.md](https://github.com/contenir/contenir-commerce/blob/main/docs/cart.md)),
kept in the buyer's session as a quantity of each item variant, and nothing else: titles, prices and availability are
read from the stored variants every time it is shown, so a price changed in the CMS shows at once and a price is never
taken from the request. This package adds the session storage, the cart page and its template.

Route a path of the site to `CartHandler`, for GET and POST, behind the session middleware:

```php
$app->route('/cart', [
    Mezzio\Session\SessionMiddleware::class,
    Contenir\Commerce\Mezzio\Handler\CartHandler::class,
], ['GET', 'POST'], 'cart');
```

A GET shows the cart. A POST changes it and redirects back to the page with a 303:

| Field | Value |
| --- | --- |
| `action` | `add` (the default) adds to the variant's line; `update` sets its quantity, and 0 removes it; `remove` removes it |
| `item_variant_id` | The variant's id |
| `quantity` | A whole number; 1 when left out |

An "add to cart" button on a product page is a form posting `item_variant_id` (and `quantity`) to the cart's path.
Each change is made by contenir-commerce's `CartEditor`, which checks it against the stored variant: its item must be
listed, the variant must have the units in stock, and a line holds at most `contenir_commerce.cart_max_quantity` units
(99 by default). A refused change shows the cart again, unchanged, with a `CartProblem` and a 400 (a request the page
cannot read) or 422 (contenir-commerce's `CartLineProblem`) status. Lines whose variant or item has since been deleted are dropped from the
session as the cart is shown; lines that can no longer be bought (unlisted, or short of stock) stay, marked, and are
left out of the totals.

### The template

The cart is rendered with `contenir-commerce::cart`, a laminas-view template the package ships, which renders inside
the site's layout. It receives:

- `cart`, contenir-commerce's `Cart\PricedCart`, priced by its `CartPricer` without a delivery address: its `lines`
  (each a `PricedLine` with `getTitle()`, `getLabel()`, `getUnitPrice()`, `quantity`, `total` and `available`), its
  `totals` (`items`, `shipping`, `total`, `tax`), and `isEmpty()` and `hasUnavailable()`;
- `problem`, this package's `Cart\CartProblem` that stopped a change, or null; `message()` gives a sentence for the buyer.

A site overrides it with a template of its own at `cart.phtml` in a path it adds for the `contenir-commerce`
namespace, or names another template:

```php
return [
    'templates' => [
        'paths' => ['contenir-commerce' => ['templates/commerce']],
    ],
];
```

The forms in the default template carry no CSRF token. A site whose session cookie is not `SameSite=Lax` or stricter
should add one in its own template and check it in a middleware before the handler.

### Configuration

Nothing is needed. To change the defaults:

```php
return [
    'contenir_commerce_mezzio' => [
        'cart' => [
            'template'    => 'contenir-commerce::cart', // the template the cart is rendered with
            'session_key' => 'contenir_commerce_cart',  // the session key the cart is kept under
        ],
    ],
    'contenir_commerce' => [
        'cart_max_quantity' => 99,                      // contenir-commerce's: the most units of one variant a line may hold
    ],
];
```

## The checkout

The checkout takes the buyer from the cart to a paid order in three steps, then thanks them:

| Step | Handler | Methods | Default path |
| --- | --- | --- | --- |
| Details: contact details, delivery address, billing address | `Handler\CheckoutDetailsHandler` | GET, POST | `/checkout` |
| Review: the order priced for the address, a voucher code, and the payment form | `Handler\ReviewHandler` | GET, POST | `/checkout/review` |
| Payment: places the order and charges the card | `Handler\PlaceOrderHandler` | POST | `/checkout/pay` |
| Thank-you: the order just paid for | `Handler\ThankYouHandler` | GET | `/checkout/thank-you` |

Route each behind the session middleware. The paths are the ones the handlers redirect between; a site that routes
them elsewhere sets them in the config (below).

```php
$app->route('/checkout', [SessionMiddleware::class, CheckoutDetailsHandler::class], ['GET', 'POST'], 'checkout');
$app->route('/checkout/review', [SessionMiddleware::class, ReviewHandler::class], ['GET', 'POST'], 'checkout.review');
$app->post('/checkout/pay', [SessionMiddleware::class, PlaceOrderHandler::class], 'checkout.pay');
$app->get('/checkout/thank-you', [SessionMiddleware::class, ThankYouHandler::class], 'checkout.thank-you');
```

Every checkout page, and the cart, is sent with `X-Robots-Tag: noindex`; the checkout's pages also with
`Cache-Control: no-store`.

### Details

`Checkout\DetailsForm` reads the details form: `name`, `email`, `phone`, `notes`; the delivery address as
`delivery_name` (the buyer's name when blank), `delivery_address_1`, `delivery_address_2`, `delivery_suburb`,
`delivery_state`, `delivery_postcode` and `delivery_country` (a two-letter code); `billing_same` (`1` when the
delivery address is billed), and the same seven `billing_` fields. Valid details are kept in the session as
`Checkout\CheckoutDetails` and become contenir-commerce's `CustomerDetails` (with its `BillingAddress`) and
`DeliveryAddress` when the order is placed. A buyer with an empty cart is sent to the cart.

### Review

`Checkout\ReviewPage` prices the cart with contenir-commerce's `CartPricer` for the delivery address and the voucher
code: its shipping charge (from the configured `ShippingRateInterface`), the voucher's discount, and the tax at the
rate the tax rule chooses for the address (none for an export, under the standard rule). It sends the buyer back to
the cart when it is empty or a line can no longer be bought, to the details step when they have given none, and to the
problem page (`Checkout\CheckoutProblem::Unshippable`) when an item cannot be shipped to the delivery country. A
POST to the review enters the `voucher_code` it carries (an empty one takes it off); a code that cannot be used is
dropped and the review says why.

### Payment

The review's payment form posts the card to `PlaceOrderHandler`: `card_name`, `card_number`, `card_expiry_month`,
`card_expiry_year` (four digits) and `card_cvn`, with `newsletter` (`1` when the buyer asks for news; recorded on
the order as `newsletterOptIn`), `csrf` and `attempt`. The handler checks the checkout again, creates the pending
order through contenir-commerce's `CartCheckout` and charges it through `DirectChargeService::chargeOrder()`:

| Outcome | Result |
| --- | --- |
| Paid | The cart and the details are cleared, and the buyer goes to the thank-you page |
| The same form submitted again | The thank-you page; nothing is charged again |
| A form from an older review, or an expired CSRF token | The review again (400); nothing is created or charged |
| A mistyped card | The review again (422) naming the field; nothing is created |
| Declined | The pending order is deleted (`Checkout\PendingOrders`), and the review shows the reason (422) with a new attempt |
| An item sold meanwhile | The pending order is deleted, the item taken out of the cart, and the problem page says the card was not charged (409) |
| No answer from the provider, or any other failure once the card may have been charged (the order not saved after the provider approved it, a listener that threw) | The order is kept for staff to check with the provider; the problem page asks the buyer to get in touch with its reference (502). The attempt ends, so the same form is never charged again |

The site registers its gateway under contenir-commerce's `DirectChargeGatewayInterface`.

**The card** goes from the request to contenir-commerce's `CardDetails` and on to the gateway, and nowhere else: it
is never kept in the session, never put back into the form, and a problem with it names the field, never what was
typed. Taking card details on the site's own page puts it in the scope of PCI DSS: serve the checkout over HTTPS and
keep request bodies out of logs.

**One attempt, one charge.** The review issues an attempt token (`Checkout\SessionPayment`) that the payment form
carries; with the order's reference it makes the charge's idempotency key, as contenir-commerce expects. A form
submitted twice is recognised by its token only if the session is locked for the length of a request, as
mezzio-session-ext's is by default: do not configure it as non-locking, or use a session store that does not lock,
for the checkout.

**Hosted checkout.** The details and review steps do not depend on how the card is taken. A shop on a hosted page
(Stripe Checkout) would post the review's form to a handler that creates the pending order and calls
`CheckoutService::beginCheckout()` instead; that handler, the thank-you completion and the webhook are to follow.

### Thank-you

The thank-you page shows the order the session says the buyer has just paid for; an order is never shown from a
reference in the URL. Without one, the buyer is sent to the cart.

### The templates

Each step renders a laminas-view template the package ships, inside the site's layout, and a site overrides it as it
overrides the cart's: `checkout-details`, `checkout-review`, `checkout-problem` and `checkout-thank-you` in the
`contenir-commerce` namespace. Every template receives `options`, the `Checkout\CheckoutOptions` (for the paths), and:

| Template | Receives |
| --- | --- |
| `checkout-details` | `values` (each field by name), `errors` (a sentence per invalid field), `error` (for the whole form, or null), `countries`, `csrf` |
| `checkout-review` | `cart` (contenir-commerce's `PricedCart`), `details` (`CheckoutDetails`), `voucherCode`, `error`, `csrf`, `attempt` |
| `checkout-problem` | `problem` (`CheckoutProblem`, with `message()`), `titles`, `country`, `orderRef` |
| `checkout-thank-you` | `order` (`AbstractOrderEntity`), `lines` (its order lines) |

Every form posts its `csrf` token; the payment form also its `attempt`.

### Configuration

```php
return [
    'contenir_commerce_mezzio' => [
        'checkout' => [
            'details_template'    => 'contenir-commerce::checkout-details',
            'review_template'     => 'contenir-commerce::checkout-review',
            'problem_template'    => 'contenir-commerce::checkout-problem',
            'thank_you_template'  => 'contenir-commerce::checkout-thank-you',
            'cart_path'           => '/cart',
            'details_path'        => '/checkout',
            'review_path'         => '/checkout/review',
            'pay_path'            => '/checkout/pay',
            'thank_you_path'      => '/checkout/thank-you',
            'session_key'         => 'contenir_commerce_checkout', // the details and the voucher code
            'payment_session_key' => 'contenir_commerce_payment',  // the attempts to pay
            'countries'           => [],                            // e.g. ['AU' => 'Australia']; any code when empty
        ],
    ],
];
```

## The order emails

`Email\OrderEmailListener` is a PSR-14 listener for contenir-commerce's order events (see its
[orders](https://github.com/contenir/contenir-commerce/blob/main/docs/orders.md#events) docs). Register it with the
site's listener provider for `Order\Event\OrderStatusChanged` and `Order\Event\RefundRecorded`; it sends:

| Event | Email | To |
| --- | --- | --- |
| `OrderStatusChanged` to `paid` (once per order) | The confirmation, and the shop's notification | The buyer; the `shop` address |
| `OrderStatusChanged` to `dispatched` | The dispatched email, with the carrier, the tracking number and the carrier's tracking page | The buyer |
| `RefundRecorded` | The refund email, with the amount and whether it is in full; headed as a cancellation when the order has been cancelled | The buyer |

Refund emails are sent from `RefundRecorded` only, so a refund that also moves the order sends one. Other statuses
send nothing. `Email\OrderEmails::resend()` sends the buyer the confirmation again, for a "resend" button in the
order admin.

Each email is sent through contenir-mail's `TransportInterface` from the container, so the transport is the site's
choice (SMTP, sendmail, a file, or another implementation of the interface), with a plain-text alternative read from
the HTML, and recorded in contenir-commerce's email log (`email_log`): `sent`, or `failed` with the reason, and the
`OrderEmail` value as its message class. **An email never throws**: one that cannot be rendered or sent is logged as
failed, so a buyer whose payment has gone through never sees an error for it, and an email log that cannot be written
is reported to the container's PSR-3 `LoggerInterface`, when it has one.

### The templates

Each email renders a laminas-view template the package ships, inside `email/layout`, with `layout` set to false so
that a renderer that wraps pages in the site's layout leaves it alone: `email/order-confirmation`,
`email/order-notification`, `email/order-dispatched` and `email/order-refunded` (the cancellation too) in the
`contenir-commerce` namespace. A site overrides them as it overrides the checkout's, to give the emails its own wording,
branding and tax-invoice details. Each receives `order` (`AbstractOrderEntity`), `lines` (its order lines) and
`subject`; the dispatched email also `trackingUrl` (or null), and the refund email `amount` (`Money`), `full` and
`cancelled`. The layout receives `content` and `subject`.

### Configuration

```php
return [
    'contenir_commerce_mezzio' => [
        'emails' => [
            'from'          => 'orders@example.com',   // required
            'from_name'     => 'Orders',
            'shop'          => 'shop@example.com',     // the shop's notification; none is sent when left out
            'subjects'      => [                        // by OrderEmail value; {orderRef} is the order's reference
                'order-confirmation' => 'Tax invoice {orderRef}',
            ],
            'templates'     => [],                      // by OrderEmail value
            'layout'        => 'contenir-commerce::email/layout',
            'tracking_urls' => [                        // by carrier, as staff record it when dispatching
                'Australia Post' => 'https://auspost.com.au/mypost/track/details/{trackingNumber}',
            ],
        ],
    ],
    'mail' => [
        'transport' => ['type' => 'smtp', 'host' => 'smtp.example.com' /* , ... */], // contenir-mail's
    ],
];
```

### Emails queued in the CMS

The CMS's commerce add-on doesn't run the site's listeners: its order steps queue the dispatched and refund emails in
contenir-commerce's `commerce_order_email_queue` (see its
[email log](https://github.com/contenir/contenir-commerce/blob/main/docs/email-log.md#queued-order-emails) docs, for
the table). `bin/contenir-commerce-emails` sends them through `Email\OrderEmails`, with the site's templates,
transport and settings, as the listener would have. Cron runs it from the site's root every minute:

```cron
* * * * * cd /path/to/site && php vendor/bin/contenir-commerce-emails
```

It reads the site's container from `config/container.php` (`--container=FILE` for another) and sends at most 50
emails a run, oldest first (`--limit=N`). Each email is taken in one conditional update before it is sent, so two
runs at once never send it twice; one that fails is in the email log as failed, with the reason, and is not tried
again. It says how many it sent, how many failed and how many were for orders no longer there, and exits 1 when it
can't read the queue. The checkout's own emails are still sent by the listener, as the order is paid.

## Development

The QA toolchain is [contenir/contenir-qa-tools](https://github.com/contenir/contenir-qa-tools).
[Mago](https://mago.carthage.software/) is a standalone binary, installed separately, at the version the CI workflow
names.

```bash
composer check             # everything below
composer cs-check          # mago format --check && mago lint
composer static-analysis   # mago analyze
composer test              # unit suite
composer test-integration  # integration suite: in-memory SQLite, a real service manager and laminas-view
composer mutation-test     # Infection
```

## Licence

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
