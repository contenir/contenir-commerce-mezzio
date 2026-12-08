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
- The order emails: `Email\OrderEmailListener`, a PSR-14 listener for contenir-commerce's `OrderStatusChanged` and
  `RefundRecorded`, sends the confirmation and the shop's notification of a paid order, the dispatched email with
  the carrier's tracking page, and the refund email (or the cancellation), through contenir-mail's
  `TransportInterface`, and records each in the email log; a failed email is logged, never thrown.
  `Email\OrderEmails::resend()` sends a confirmation again. Default templates a site overrides; settings are read from
  `contenir_commerce_mezzio.emails`.
- Requires contenir/contenir-commerce `2.0.x-dev`, for its cart, direct charges and billing address, until it is
  tagged, mezzio/mezzio-csrf, contenir/contenir-mail `^0.4` and psr/log.
- Queued order emails: `bin/contenir-commerce-emails` (`Console\SendQueuedEmailsCommand`), run from cron, sends the
  emails contenir-commerce's `OrderEmailQueue` queued where the site's listeners don't run, such as in the CMS, through
  `Email\QueuedOrderEmails` and `OrderEmails`, as the listener would have sent them. Each is taken before it is sent,
  so it goes out once; a failure is in the email log.
