# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- The package, with its `ConfigProvider`.
- The session cart: `Handler\CartHandler` shows contenir-commerce's cart and adds, updates and removes its lines
  through contenir-commerce's `CartEditor`, which checks each against the stored variant, and keeps it in the
  mezzio-session session (`Cart\SessionCart`). The cart is priced by contenir-commerce's `CartPricer`. The default
  template, `contenir-commerce::cart`, is one a site overrides. Settings are read from `contenir_commerce_mezzio.cart`.
- The checkout, with a direct charge: `Handler\CheckoutDetailsHandler` (contact details, delivery and billing
  addresses), `Handler\ReviewHandler` (the order priced for the address, with its shipping charge, voucher discount
  and tax), `Handler\PlaceOrderHandler` (places the order and charges the card through contenir-commerce's
  `DirectChargeService`, one charge per attempt token; a declined card deletes the pending order) and
  `Handler\ThankYouHandler`, with the problem page for an item that cannot be shipped or has sold, CSRF tokens from
  mezzio-csrf on every form, and default templates a site overrides. Settings are read from
  `contenir_commerce_mezzio.checkout`.
- The cart and the checkout's pages are sent with `X-Robots-Tag: noindex`.
- Requires contenir/contenir-commerce `2.0.x-dev`, for its cart, direct charges and billing address, until it is
  tagged, and mezzio/mezzio-csrf.
