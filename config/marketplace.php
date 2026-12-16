<?php

return [
    'subdomain' => env('MARKETPLACE_SUBDOMAIN', 'campus'),
    'domain' => env('MARKETPLACE_DOMAIN', env('APP_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST))),
    'full_domain' => env('MARKETPLACE_FULL_DOMAIN', null),
    'use_subdomain' => env('MARKETPLACE_USE_SUBDOMAIN', true),
    // Discovery availability is independent of payment-provider coverage.
    'discovery_countries' => require __DIR__.'/discovery-countries.php',
    'feeds' => [
        'freehire' => [
            'enabled' => (bool) env('FREEHIRE_FEED_ENABLED', false),
            'url' => env('FREEHIRE_FEED_URL', 'https://freehire.me/api/v1/jobs'),
            'owner_id' => env('MARKETPLACE_FEED_OWNER_ID'),
            'limit' => (int) env('FREEHIRE_FEED_LIMIT', 100),
        ],
        // Nigerian jobs (public RSS; each new job's page is read once for its application email).
        'myjobmag' => [
            'enabled' => (bool) env('MYJOBMAG_FEED_ENABLED', false),
            'url' => env('MYJOBMAG_FEED_URL', 'https://www.myjobmag.com/jobsxml_by_categories.xml'),
            'owner_id' => env('MARKETPLACE_FEED_OWNER_ID'),
            'limit' => (int) env('MYJOBMAG_FEED_LIMIT', 100),
        ],
        'jobicy' => [
            'enabled' => (bool) env('JOBICY_FEED_ENABLED', false),
            'url' => env('JOBICY_FEED_URL', 'https://jobicy.com/api/v2/remote-jobs'),
            'owner_id' => env('MARKETPLACE_FEED_OWNER_ID'),
            'limit' => (int) env('JOBICY_FEED_LIMIT', 100),
        ],
    ],
];
