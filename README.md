# UniRate for Matomo

[![Test](https://github.com/UniRate-API/matomo-unirate/actions/workflows/test.yml/badge.svg)](https://github.com/UniRate-API/matomo-unirate/actions/workflows/test.yml)

## Description

Live currency exchange rates inside Matomo, powered by [UniRate API](https://unirateapi.com).

* **Dashboard widget "Exchange rates (UniRate)"** (Ecommerce category): today's rates for your base currency against a list of currencies you choose. Handy next to ecommerce revenue when you sell in several currencies.
* **Two Reporting API methods** for your own scripts and reports:
  * `UniRate.getRates` (optional `base`, `currencies`) returns rows of `currency`, `rate`.
  * `UniRate.convert` (`amount`, `from`, `to`) converts an amount at the current rate.
* Rates are cached for 30 minutes per base currency, so dashboards do not call the API on every view.

**External service.** To fetch rates the plugin sends your UniRate API key and the requested ISO currency codes to `https://api.unirateapi.com` over HTTPS, using Matomo's own HTTP client. No visitor, tracking or site data is sent. A free API key is available at [unirateapi.com](https://unirateapi.com); see the [UniRate terms and pricing](https://unirateapi.com) for limits.

## Setup

1. Install the plugin from the Marketplace and activate it.
2. Go to **Administration › System › General settings › UniRate** and enter your API key, the base currency (e.g. `USD`) and the currencies to show (e.g. `EUR,GBP,JPY`).
3. Add the widget from **Dashboard › Ecommerce › Exchange rates (UniRate)**.

API example:

```
index.php?module=API&method=UniRate.convert&amount=100&from=USD&to=EUR&format=json&token_auth=...
→ {"amount":100,"from":"USD","to":"EUR","result":93.5}
```

## Development

* `php tests/run.php` runs the offline unit tests (plain PHP, no dependencies). `UNIRATE_LIVE=1 UNIRATE_API_KEY=... php tests/run.php` adds a live call.
* `tests/integration.sh` installs Matomo 5 with MariaDB inside the official `matomo:5-apache` image, activates the plugin and checks settings, both API methods and the widget against the live API.

The plugin bundles no third-party libraries.

## Links

* UniRate API: https://unirateapi.com
* UniRate SDKs and integrations: https://unirate-api.github.io/

## License

GPL v3 or later.
