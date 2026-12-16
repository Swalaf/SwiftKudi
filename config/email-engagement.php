<?php

return [
    // Master switch for automated campaigns. Transactional email is never affected.
    'enabled' => env('EMAIL_ENGAGEMENT_ENABLED', true),

    // Scheduled send times are interpreted in this timezone.
    'timezone' => env('EMAIL_ENGAGEMENT_TIMEZONE', 'Africa/Lagos'),

    // Market used for members who have not chosen a discovery country.
    'default_country' => env('EMAIL_DEFAULT_COUNTRY', 'NG'),

    // Optional (non-transactional) emails per member.
    'max_per_day' => (int) env('EMAIL_MAX_PER_DAY', 1),
    'max_per_week' => (int) env('EMAIL_MAX_PER_WEEK', 3),

    // Emails per campaign per run, to stay inside the SMTP plan's limits.
    'batch' => (int) env('EMAIL_ENGAGEMENT_BATCH', 150),

    // Delivery attempts before a message is marked failed; minutes to wait after each failure.
    'max_attempts' => (int) env('EMAIL_MAX_ATTEMPTS', 4),
    'backoff_minutes' => [15, 60, 240],

    // Optional emails go only to verified addresses.
    'require_verified' => env('EMAIL_REQUIRE_VERIFIED', true),

    // Re-engagement after this many days away, and never after max_days.
    'inactive_after_days' => [7, 21, 45],
    'inactive_max_days' => (int) env('EMAIL_INACTIVE_MAX_DAYS', 180),

    // Minimum fresh listings before an alert is worth sending.
    'alert_min_items' => 3,
    'items_per_email' => 6,

    // Notification categories that may wait for a daily/weekly digest.
    'digestible_categories' => ['jobs', 'reviews', 'system', 'marketing'],
];
