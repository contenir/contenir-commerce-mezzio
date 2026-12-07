# contenir/contenir-commerce-mezzio

[![Continuous Integration](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/contenir/contenir-commerce-mezzio/actions/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/contenir/contenir-commerce-mezzio/graph/badge.svg)](https://codecov.io/gh/contenir/contenir-commerce-mezzio)

The Mezzio adapter for [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce): the web layer of a
Contenir shop. contenir-commerce holds the rules (items and variants, money, orders and payments) and has no web
plumbing of its own; this package gives a Mezzio site the handlers, session storage and default templates on top of
it, which the site overrides where it needs its own.

The package is new and has no release yet.

## Requirements

- PHP 8.3, 8.4 or 8.5
- [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce) 2.0 (a release candidate; see its
  README for the stability flags a site needs)

## Install

```bash
composer require contenir/contenir-commerce-mezzio
```

laminas-component-installer adds `Contenir\Commerce\Mezzio\ConfigProvider` to `config/config.php`.

## Development

The QA toolchain is [contenir/contenir-qa-tools](https://github.com/contenir/contenir-qa-tools).
[Mago](https://mago.carthage.software/) is a standalone binary, installed separately, at the version the CI workflow
names.

```bash
composer check             # everything below
composer cs-check          # mago format --check && mago lint
composer static-analysis   # mago analyze
composer test              # unit suite
composer test-integration  # integration suite
composer mutation-test     # Infection
```

## Licence

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
