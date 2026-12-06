# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- The package, with its `ConfigProvider`.
- The session cart: `Handler\CartHandler` shows the cart and adds, updates and removes its lines, each checked
  against the stored variant and its item, and keeps it in the mezzio-session session (`Cart\SessionCart`). The
  default template, `contenir-commerce::cart`, is one a site overrides. `Cart\CartPricer` prices a cart from the
  stored variants, and `Cart\PricedCart::purchaseItems()` gives its lines as contenir-commerce `PurchaseItem`s for
  checkout. Settings are read from `contenir_commerce_mezzio.cart`.
