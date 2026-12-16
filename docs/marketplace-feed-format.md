# Marketplace feed format

SwiftKudi imports records only from feeds you are allowed to reuse, such as a partner API, licensed dataset, affiliate network export, or a provider-submitted file. The importer does not crawl websites.

Run a validation-only import first:

```bash
php artisan marketplace:import-feed jobs storage/app/feeds/jobs.json --owner=1 --source="Partner name" --dry-run
```

Remove `--dry-run` after reviewing the counts and errors. Re-importing the same `source` and `reference` updates the existing listing instead of creating a duplicate.

The file can be a JSON array or an object with an `items` array. Every item requires `reference`, `title`, `description`, and `source_url`.

```json
{
  "items": [
    {
      "reference": "partner-job-1042",
      "title": "Remote product designer",
      "description": "Design web and mobile product flows.",
      "source_url": "https://partner.example/jobs/1042",
      "contact_url": "https://partner.example/jobs/1042/apply",
      "provider_name": "Example Studio",
      "country_code": "GB",
      "currency_code": "GBP",
      "delivery_mode": "remote",
      "price_min": 2500,
      "price_max": 4000,
      "expires_at": "2026-12-31T23:59:59Z"
    }
  ]
}
```

Supported types are `jobs`, `services`, `products`, and `growth`. Optional common fields include `origin` (`external`, `partner`, or `affiliate`), `affiliate_url`, `affiliate_network`, `contact_url`, `provider_name`, `country_code`, `region`, `city`, `currency_code`, `language_code`, `delivery_mode`, and `expires_at`.

Affiliate URLs are available publicly and are disclosed as affiliate offers. Ordinary external contact links require a SwiftKudi login. Every outbound visit is counted without storing the visitor's raw IP address.

## Live Freehire jobs

SwiftKudi can synchronize current jobs from Freehire's free, keyless, MIT-licensed API. The records remain attributed to Freehire and link to each original employer posting.

```bash
php artisan marketplace:sync-freehire --owner=1 --limit=100 --dry-run
php artisan marketplace:sync-freehire --owner=1 --limit=100
```

For hourly production updates, set `FREEHIRE_FEED_ENABLED=true` and `MARKETPLACE_FEED_OWNER_ID` to an existing system user. Repeated runs update matching jobs rather than duplicating them.

## OpenStreetMap local providers

Import attributed providers for a geographic bounding box (`south,west,north,east`). Run one controlled region at a time; public OpenStreetMap infrastructure is not intended for an unrestricted worldwide bulk crawl.

```bash
php artisan marketplace:sync-osm-services "6.35,3.20,6.70,3.60" --owner=1 --limit=100 --dry-run
```

## Approved WooCommerce stores

The public WooCommerce Store API needs no key, but only connect stores whose products SwiftKudi is authorized to promote or aggregate.

```bash
php artisan marketplace:sync-woocommerce https://approved-store.example --owner=1 --source="Store name" --dry-run
```

## Live Jobicy jobs

Jobicy's public API is a free, keyless source for attributed remote-job listings. SwiftKudi keeps Jobicy as the named source and preserves each canonical Jobicy URL.

```bash
JOBICY_FEED_ENABLED=true
JOBICY_FEED_LIMIT=100
php artisan marketplace:sync-jobicy --owner=1
```

The scheduled sync runs every six hours when the feed and owner are configured.
