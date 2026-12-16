<?php

namespace App\Services;

use App\Models\DigitalProduct;
use App\Models\GrowthListing;
use App\Models\Job;
use App\Models\ProfessionalService;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketplaceFeedImporter
{
    private const MODELS = [
        'jobs' => Job::class,
        'services' => ProfessionalService::class,
        'products' => DigitalProduct::class,
        'growth' => GrowthListing::class,
    ];

    public function import(string $type, array $items, int $ownerId, string $sourceName, bool $dryRun = false): array
    {
        if (!isset(self::MODELS[$type])) {
            throw ValidationException::withMessages(['type' => 'Supported feed types: jobs, services, products, growth.']);
        }

        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'ignored' => 0, 'errors' => []];

        foreach ($items as $index => $item) {
            try {
                $attributes = $this->normalize($type, (array) $item, $ownerId, $sourceName);
                $modelClass = self::MODELS[$type];
                $existing = $modelClass::query()
                    ->where('source_name', $sourceName)
                    ->where('source_reference', $attributes['source_reference'])
                    ->first();

                // Only jobs that publish a business contact go live; members reach them on SwiftKudi.
                if ($type === 'jobs' && ListingContactExtractor::jobsNeedContact()
                    && (($attributes['source_metadata']['contact_policy'] ?? null) !== 'public_business_contact')) {
                    if (!$existing) {
                        $summary['ignored']++;
                        continue;
                    }
                    $attributes['status'] = 'paused';
                }

                if ($dryRun) {
                    $summary[$existing ? 'updated' : 'created']++;
                    continue;
                }

                DB::transaction(function () use ($modelClass, $existing, $attributes, &$summary, $type) {
                    if ($existing) {
                        // Source refreshes must not undo an administrator's visibility decision.
                        if (\Illuminate\Support\Facades\Schema::hasTable('admin_operation_events')) {
                            $kind = $type === 'jobs' ? (app(DiscoveryFeed::class)->isGig($existing) ? 'gigs' : 'jobs') : ($type === 'products' ? $existing->product_kind : ($type === 'services' ? ($existing->provider_kind === 'artisan' ? 'artisans' : 'professionals') : 'growth'));
                            $decision = DB::table('admin_operation_events')->where('subject', $kind.':'.$existing->id)->whereIn('action',['listing.hide','listing.restore'])->latest('id')->value('action');
                            if ($decision === 'listing.hide') { unset($attributes['status'], $attributes['is_active']); }
                        }
                        $existing->fill($attributes)->save();
                        $summary['updated']++;
                    } else {
                        $modelClass::create($attributes);
                        $summary['created']++;
                    }
                });
            } catch (\Throwable $exception) {
                $summary['skipped']++;
                $summary['errors'][] = ['row' => $index + 1, 'message' => $exception->getMessage()];
            }
        }

        return $summary;
    }

    private function normalize(string $type, array $item, int $ownerId, string $sourceName): array
    {
        foreach (['reference', 'title', 'description', 'source_url'] as $required) {
            if (blank($item[$required] ?? null)) {
                throw ValidationException::withMessages([$required => "{$required} is required."]);
            }
        }

        foreach (['source_url', 'contact_url', 'affiliate_url'] as $urlField) {
            if (!blank($item[$urlField] ?? null) && !$this->isWebUrl($item[$urlField])) {
                throw ValidationException::withMessages([$urlField => "{$urlField} must be an HTTP or HTTPS URL."]);
            }
        }

        $origin = !blank($item['affiliate_url'] ?? null) ? 'affiliate' : ($item['origin'] ?? 'external');
        if (!in_array($origin, ['external', 'affiliate', 'partner'], true)) {
            throw ValidationException::withMessages(['origin' => 'Imported listings must be external, affiliate, or partner listings.']);
        }

        $common = [
            'user_id' => $ownerId,
            'title' => trim(strip_tags((string) $item['title'])),
            'description' => \App\Support\PlainText::from((string) $item['description']),
            'listing_origin' => $origin,
            'country_code' => $this->countryCode($item['country_code'] ?? null),
            'region' => $this->nullableText($item['region'] ?? null),
            'city' => $this->nullableText($item['city'] ?? null),
            'currency_code' => strtoupper(substr((string) ($item['currency_code'] ?? 'USD'), 0, 3)),
            'language_code' => strtolower(substr((string) ($item['language_code'] ?? 'en'), 0, 12)),
            'delivery_mode' => $this->deliveryMode($item['delivery_mode'] ?? 'remote'),
            'source_name' => $sourceName,
            'source_url' => $item['source_url'],
            'source_reference' => substr((string) $item['reference'], 0, 255),
            'source_checked_at' => now(),
            'source_expires_at' => $this->date($item['expires_at'] ?? null),
            'external_provider_name' => $this->nullableText($item['provider_name'] ?? null),
            'external_contact_url' => $item['contact_url'] ?? null,
            'affiliate_network' => $this->nullableText($item['affiliate_network'] ?? null),
            'affiliate_url' => $item['affiliate_url'] ?? null,
            'affiliate_disclosure' => !blank($item['affiliate_url'] ?? null),
            'source_metadata' => Arr::except($item, ['description', 'contact_url', 'affiliate_url', 'application_text']),
        ];
        // Keep the poster's own published email/phone/WhatsApp so members can reach them on SwiftKudi.
        // A separate "how to apply" text (read from the source page) is used to find the contact only, never stored.
        $common['source_metadata'] = app(ListingContactExtractor::class)->enrich($common['source_metadata'], $common['description'] . "\n" . ($item['application_text'] ?? ''))
            ?? $common['source_metadata'];
        // Work listings: the contact is kept in metadata for the paid contact button and removed from the
        // text, so it's never readable for free on the page, in the app or in search results.
        if ($type === 'jobs') {
            $common['description'] = ListingContactExtractor::redact($common['description']);
        }

        return array_merge($common, match ($type) {
            'jobs' => [
                'job_type' => $item['job_type'] ?? 'contract',
                'experience_level' => $item['experience_level'] ?? 'intermediate',
                'budget_min' => (float) ($item['price_min'] ?? $item['price'] ?? 0),
                'budget_max' => (float) ($item['price_max'] ?? $item['price'] ?? $item['price_min'] ?? 0),
                'location' => $this->nullableText($item['location'] ?? null),
                'status' => 'active',
                'positions_available' => max(1, (int) ($item['positions'] ?? 1)),
                'expires_at' => $this->date($item['expires_at'] ?? null),
                'published_at' => $this->date($item['posted_at'] ?? null),
            ],
            'services' => [
                'provider_kind' => ($item['provider_kind'] ?? '') === 'artisan' ? 'artisan' : 'professional',
                'price' => max(0, (float) ($item['price'] ?? 0)),
                'delivery_days' => max(1, (int) ($item['delivery_days'] ?? 1)),
                'revisions_included' => max(0, (int) ($item['revisions'] ?? 0)),
                'status' => 'active',
            ],
            'products' => [
                'product_kind' => ($item['product_kind'] ?? '') === 'physical' ? 'physical' : 'digital',
                'price' => max(0, (float) ($item['price'] ?? 0)),
                'sale_price' => isset($item['sale_price']) ? max(0, (float) $item['sale_price']) : null,
                'tags' => array_values(array_filter((array) ($item['tags'] ?? []))),
                'is_active' => true,
                'is_free' => (bool) ($item['is_free'] ?? false),
                'license_type' => 1,
                'version' => 1,
            ],
            'growth' => [
                'type' => in_array($item['type'] ?? '', ['backlinks', 'influencer', 'newsletter', 'leads'], true) ? $item['type'] : 'leads',
                'price' => max(0, (float) ($item['price'] ?? 0)),
                'delivery_days' => max(1, (int) ($item['delivery_days'] ?? 1)),
                'specs' => (array) ($item['specs'] ?? []),
                'status' => 'active',
            ],
        });
    }

    private function isWebUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    private function countryCode(?string $value): ?string
    {
        $value = strtoupper(trim((string) $value));
        return preg_match('/^[A-Z]{2}$/', $value) ? $value : null;
    }

    private function deliveryMode(string $value): string
    {
        return in_array($value, ['remote', 'local', 'hybrid', 'global'], true) ? $value : 'remote';
    }

    private function nullableText($value): ?string
    {
        $value = trim(strip_tags((string) $value));
        return $value === '' ? null : mb_substr($value, 0, 255);
    }

    private function date($value): ?Carbon
    {
        return blank($value) ? null : Carbon::parse($value);
    }
}
