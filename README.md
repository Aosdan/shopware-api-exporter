# Shopware 6 Product CSV Exporter

A small, dependency-free PHP tool that exports products from a
[Shopware 6](https://www.shopware.com/) shop to CSV through the Admin API —
the kind of quick integration job that comes up when a merchant needs product
data in a spreadsheet, a feed, or another system.

## What it does

- Authenticates with the OAuth2 **client credentials** grant using integration
  access keys (Settings → System → Integrations in the Shopware admin)
- Reads products via `POST /api/search/product` with field includes and the
  manufacturer association, following pagination until your limit is reached
- Re-authenticates once automatically if the token expires mid-run
- Writes semicolon-delimited CSV: product number, name, manufacturer, EAN,
  stock, active flag, gross price
- Clear error messages with the API's own error detail, non-zero exit codes

## Try it without a shop

Demo mode uses fictional sample data in the exact shape the Admin API returns,
so you can see the output with no credentials:

```bash
composer dump-autoload
php bin/export-products.php --demo
```

```csv
product_number;name;manufacturer;ean;stock;active;gross_price
SW10001;"Trail Running Shoes";NordPeak;4001234567890;42;1;119.95
SW10002;"Insulated Steel Bottle 750ml";NordPeak;4001234567906;0;1;24.50
SW10003;"Merino Base Layer, Long Sleeve";;;17;0;59.00
```

## Export from a real shop

1. In the Shopware admin, create an integration and note its access key ID
   and secret access key.
2. Provide them via environment variables (never commit real keys):

```bash
export SHOPWARE_URL="https://your-shop.example.com"
export SHOPWARE_CLIENT_ID="SWIA..."
export SHOPWARE_CLIENT_SECRET="..."
php bin/export-products.php --limit=500 --out=products.csv
```

Without `--out` the CSV goes to stdout, so it pipes into other tools.
Without `--limit` all products are exported.

## Tests

```bash
php tests/run.php
```

The test runner is dependency-free and covers row mapping, price formatting,
missing manufacturer/EAN handling, and CSV output.

## Requirements

PHP >= 8.1 with ext-curl and ext-json. No Composer packages required —
`composer dump-autoload` is only used for PSR-4 autoloading.

## Why I built it

In Shopware projects I kept needing product data outside the shop —
for a spreadsheet check, a price comparison, or handing data to
another system. Doing that through the admin export or by hand is
slow and easy to get wrong, so I wrote the smallest tool that does
it through the Admin API and can be re-run whenever the data changes.

## Known limits

- Products only. Categories, orders and customers are not exported.
- Prices are the gross price of the default currency; multi-currency
  shops and customer-group prices are not handled.
- It reads the whole catalogue up to `--limit`; there is no
  "changed since" filter yet, so large shops export more than needed.

## Next steps

- `--since` filter on `updatedAt` for incremental exports
- Optional category path column
- Retry with backoff on HTTP 429 instead of failing the run
