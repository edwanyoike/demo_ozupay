# Search demo catalogue

`search-products.json` contains 194 sample products from https://dummyjson.com/products
plus six explicitly labelled twin packs, for 200 base products. Images are imported
into the WordPress media library, with a featured image and galleries where
provided. Sample customer reviews are deliberately not imported.

Current demo server: `root@152.53.52.32`, SSH port `9304`. The old
`152.53.236.151` server retains a stale demo installation; do not import there.

Run on the current demo server with both files in the same directory:

```sh
sudo -u www-data wp eval-file /path/to/seed-search-products.php --path=/var/www/demo_ozupay
sudo -u www-data wp eval-file /path/to/expand-search-products.php --path=/var/www/demo_ozupay
sudo -u www-data wp eval-file /path/to/verify-search-products.php --path=/var/www/demo_ozupay
```

The script checks the site hostname, uses SKUs `TS-DEMO-001` through
`TS-DEMO-200`, and marks products with `_turbo_search_demo_seed=catalogue-v1`.
Reruns refresh seeded names, slugs and descriptions and resume missing image imports. Existing
products outside this seed are untouched. Prices are illustrative (source prices
multiplied by 130 for a KES store), not current exchange-rate conversions.
Stock, brand attributes, categories, short/full descriptions and sale prices are
included. No orders or reviews are generated.

`expand-search-products.php` adds nine named editions of every base product,
bringing the catalogue to 2,000 products. It reuses the base products' media
attachments and assigns stable SKUs `TS-DEMO-0201` through `TS-DEMO-2000`.
`repair-expanded-product-copy.php` is an idempotent repair pass for catalogues
created before the second-save safeguard was added to the expansion script.

The theme excludes marked seed products from its checkout-specific name,
description and permalink overrides. Re-index seeded products after importing
so Turbo Search uses their final names and links.
