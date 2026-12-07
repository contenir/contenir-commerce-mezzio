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
- Requires contenir/contenir-commerce `2.0.x-dev`, for its cart, until it is tagged.
