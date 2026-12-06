# contenir/contenir-commerce-mezzio

[![Continuous Integration](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/contenir/contenir-commerce-mezzio/graph/badge.svg)](https://codecov.io/gh/contenir/contenir-commerce-mezzio)

The Mezzio adapter for [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce): the web layer of a
Contenir shop. contenir-commerce holds the rules (items and variants, money, orders and payments) and has no web
plumbing of its own; this package gives a Mezzio site the handlers, session storage and default templates on top of
it, which the site overrides where it needs its own.

The package is new and has no release yet. It has the cart so far; the checkout, thank-you and payment webhook
handlers and the order emails are to follow.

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

### Checking out

Read the cart with `SessionCart` and create its pending order with contenir-commerce's `CartCheckout`, which records
the totals `CartPricer` shows; price it for a delivery address with `CartPricer::price($cart, $address)`. The checkout
handlers are to follow in this package.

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
