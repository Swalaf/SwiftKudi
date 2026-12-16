<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Conservative relevance, not a promise of hiring or provider verification. */
class DiscoveryFeed
{
    public const SCOPES = [
        'all' => 'Everywhere open to you',
        'local' => 'Near me',
        'national' => 'In my country',
        'remote' => 'Remote',
        'international' => 'Abroad',
    ];

    public function country(Request $request): ?string
    {
        $request->validate(['country' => ['nullable', 'string', 'size:2']]);

        // First visit with no saved choice: start from the visitor's likely country.
        // It is shown on the page and can be changed (or set to worldwide) at any time.
        // A guessed country is guessed again on later visits (the time zone is known after the first page).
        if (!$request->has('country') && (!$request->session()->exists('discovery_country') || $request->session()->get('discovery_country_inferred')) && !$request->user()?->discovery_country
            && ($inferred = $this->inferCountry($request))) {
            $request->session()->put('discovery_country', $inferred);
            $request->session()->put('discovery_country_inferred', true);
        }
        if ($request->has('country')) {
            $request->session()->forget('discovery_country_inferred');
        }

        $country = $request->has('country') ? strtoupper((string) $request->query('country')) : $request->session()->get('discovery_country', $request->user()?->discovery_country);
        if ($country && !array_key_exists($country, config('marketplace.discovery_countries', []))) {
            abort(422, 'Choose an available discovery country.');
        }
        if ($request->has('country')) {
            $request->session()->put('discovery_country', $country ?: null);
            if ($request->user() && $request->user()->discovery_country !== ($country ?: null)) $request->user()->update(['discovery_country' => $country ?: null]);
        }
        return $country ?: null;
    }

    /** Country from a CDN header, the browser timezone (sk_tz cookie) or the browser language region. */
    public function inferCountry(Request $request): ?string
    {
        $known = config('marketplace.discovery_countries', []);
        $candidates = [strtoupper((string) $request->header('CF-IPCountry'))];

        $timezone = (string) $request->cookie('sk_tz');
        if ($timezone !== '' && in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $candidates[] = strtoupper((string) ((new \DateTimeZone($timezone))->getLocation()['country_code'] ?? ''));
        }

        // Browser language is not used: most Nigerian browsers say "en-US", which sent visitors to US jobs.
        foreach ($candidates as $code) {
            if ($code !== '' && $code !== 'XX' && array_key_exists($code, $known)) {
                return $code;
            }
        }

        // SwiftKudi is built for Nigeria: start there when nothing better is known (visitors can change it).
        $default = strtoupper((string) config('email-engagement.default_country', 'NG'));
        return array_key_exists($default, $known) ? $default : null;
    }

    /** Where the member wants to work: remembered per session and on their discovery profile. */
    public function scope(Request $request): string
    {
        $request->validate(['scope' => ['nullable', 'in:' . implode(',', array_keys(self::SCOPES))]]);

        if ($request->filled('scope')) {
            $request->session()->put('discovery_scope', $request->query('scope'));
            if ($user = $request->user()) {
                $raw = \Illuminate\Support\Facades\DB::table('discovery_profiles')->where('user_id', $user->id)->value('preferences');
                $prefs = array_merge($raw ? (json_decode($raw, true) ?: []) : [], ['scope' => $request->query('scope')]);
                \Illuminate\Support\Facades\DB::table('discovery_profiles')->updateOrInsert(['user_id' => $user->id], ['preferences' => json_encode($prefs), 'updated_at' => now(), 'created_at' => now()]);
            }
        }

        $scope = $request->session()->get('discovery_scope');
        if (!$scope && $request->user()) {
            $raw = \Illuminate\Support\Facades\DB::table('discovery_profiles')->where('user_id', $request->user()->id)->value('preferences');
            $scope = $raw ? (json_decode($raw, true)['scope'] ?? null) : null;
        }

        return array_key_exists((string) $scope, self::SCOPES) ? $scope : 'all';
    }

    /** The member's city or state, when known, for "Near me". */
    public function locality(Request $request): ?string
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }
        $raw = \Illuminate\Support\Facades\DB::table('discovery_profiles')->where('user_id', $user->id)->value('preferences');
        $prefs = $raw ? (json_decode($raw, true) ?: []) : [];

        return trim((string) ($prefs['city'] ?? $user->freelancerProfile?->city ?? $user->freelancerProfile?->region ?? '')) ?: null;
    }

    /**
     * Whether an eligible listing fits the chosen scope.
     * local: in-person in the member's country (and city/state when known); national: in the country;
     * remote: remote or worldwide work; international: open to the member but based abroad.
     */
    public function inScope($record, ?string $country, string $scope, ?string $locality = null): bool
    {
        $code = strtoupper((string) $record->country_code);
        $mode = (string) $record->delivery_mode;

        return match ($scope) {
            'local' => $mode === 'local' && $country && $code === $country
                && (!$locality || mb_stripos(($record->city ?? '') . ' ' . ($record->region ?? '') . ' ' . ($record->location ?? ''), $locality) !== false),
            'national' => $country && $code === $country,
            'remote' => in_array($mode, ['remote', 'global'], true),
            'international' => $mode === 'global' || ($code !== '' && $code !== $country && $mode !== 'local'),
            default => true,
        };
    }

    public function curate(Collection $records, ?string $country, int $limit = 6): Collection
    {
        return $records->filter(fn ($record) => $this->eligible($record, $country))
            ->sortByDesc(fn ($record) => $this->score($record, $country))
            ->unique(fn ($record) => mb_strtolower(trim($record->title)).'|'.mb_strtolower((string) $record->external_provider_name))
            ->take($limit)->values();
    }

    public function eligible($record, ?string $country): bool
    {
        if (($record->expires_at && $record->expires_at->isPast()) || ($record->source_expires_at && $record->source_expires_at->isPast())) return false;
        if ($record instanceof \App\Models\ProfessionalService && $record->source_name === 'OpenStreetMap') {
            $office = $record->source_metadata['osm_tags']['office'] ?? null;
            if ($office && !in_array($office,['accountant','architect','consulting','engineer','financial','insurance','it','lawyer','notary','real_estate','surveyor','tax_advisor','therapist','translator','advertising_agency','graphic_design'],true)) return false;
        }
        $isOpportunity = $record instanceof \App\Models\Job;
        if ($isOpportunity && $record->is_external && (in_array($record->source_metadata['availability'] ?? '',['talent-network','training-program'],true) || preg_match('/(?:training|certification|bootcamp) (?:program(?:me)?|course)|program(?:me)?\s*[-–:]?\s*(?:arabic|english)[- ]language training/i',$record->title))) return false;
        // Contact-only mode: a crawled listing is shown only when the poster published a direct
        // email, phone or WhatsApp, so members never have to leave SwiftKudi to respond.
        // Jobs may link out to the original listing (jobs_link_out); gigs never do: a gig is pitched
        // on SwiftKudi or through the poster's own contact.
        if ($record->is_external && ListingContactExtractor::contactOnly() && !($isOpportunity && ListingContactExtractor::jobsLinkOut() && !$this->isGig($record)) && !app(OpportunityContact::class)->details($record)) return false;
        if ($record->is_external) {
            if (!$record->source_url || !$record->source_checked_at || $record->source_checked_at->lt(now()->subHours(48))) return false;
            // A sync timestamp is not the original publication date.
            if ($isOpportunity && (!$record->published_at || $record->published_at->lt(now()->subDays(7)) || $record->published_at->gt(now()->addMinutes(5)))) return false;
        }
        $meta = $record->source_metadata ?? [];
        $allowed = $this->countryList($meta['eligible_countries'] ?? $meta['allowed_countries'] ?? $meta['countries'] ?? []);
        $excluded = $this->countryList($meta['excluded_countries'] ?? []);
        $global = $record->delivery_mode === 'global' || in_array(strtolower(trim((string) ($meta['location'] ?? ''))), ['anywhere', 'worldwide', 'global'], true);
        // Catch contradictory residency/visa requirements, including worldwide-looking headlines.
        // Whether the text asks for residency, visa or region limits depends only on the description, so it is
        // worked out once per listing version and remembered (the three pattern scans were the slowest part of every feed build).
        if ($isOpportunity && $this->needsEligibilityReview($record) && (($meta['eligibility_reviewed'] ?? false) !== true || !$country || !in_array($country, $allowed, true))) return false;
        if ($country && in_array($country, $excluded, true)) return false;
        if ($allowed) return $country ? in_array($country, $allowed, true) : false;
        // A native downloadable product needs no shipping coverage; explicit country exclusions still apply.
        if ($record instanceof \App\Models\DigitalProduct && !$record->is_external && $record->product_kind==='digital' && !$record->country_code && $record->delivery_mode!=='local' && (!$excluded || $country)) return true;
        if ($record->country_code) return $country && strtoupper($record->country_code) === $country;
        if ($excluded && !$country) return false;
        return $global;
    }

    /** True when a listing's text states residency, visa, clearance or regional limits that need a human review. */
    protected function needsEligibilityReview($record): bool
    {
        $key = 'elig-text:' . $record->getKey() . ':' . ($record->updated_at ? $record->updated_at->getTimestamp() : 0) . ':' . strlen((string) $record->description);
        return (bool) \Illuminate\Support\Facades\Cache::remember($key, now()->addDay(), function () use ($record) {
            $text = mb_strtolower(strip_tags((string) $record->description));
            return preg_match('/(?:must|need to|required to|only|restricted to|eligible to|authorized to|authorised to|right to)\s+(?:be\s+)?(?:based|reside|live|work|citizen)|(?:citizenship|security clearance|work authori[sz]ation|no visa sponsorship|(?:us|u\.s\.|uk|eu|europe)\s+only)/iu', $text) === 1
                || preg_match('/citizens?(?:hip)?|security clearance|work permit|visa sponsorship|residen(?:cy|ce|t)|(?:us|usa|u\.s\.|uk|eu|europe)[ -]+only|time[ -]?zone|EMEA|EEA|must be located|must live/iu', $text) === 1
                || preg_match('/\blatam\b|latin america|north america|south america|european union|europe-based|africa[- ]only|(?:talent|candidates?|applicants?|freelancers?|workers?)\s+(?:from|in|across)\s+(?:the\s+)?(?:us|united states|uk|united kingdom|canada|europe|australia)|(?:based|located|residing)\s+in\s+(?:the\s+)?(?:us\b|united states|uk\b|united kingdom|canada|europe|australia)/iu', $text) === 1;
        });
    }

    public function isGig(\App\Models\Job $job): bool
    {
        $kind = $job->source_metadata['opportunity_kind'] ?? null;
        if ($kind) return $kind === 'gig';
        // Employment aggregators cannot become project feeds through a contract-type default.
        return !$job->is_external && $job->job_type === 'contract';
    }

    private function countryList($countries): array
    {
        return array_map('strtoupper', array_values(array_filter((array) $countries, fn ($code) => is_string($code) && preg_match('/^[a-z]{2}$/i', $code))));
    }

    public function score($record, ?string $country): int
    {
        $score = $country && strtoupper((string) $record->country_code) === $country ? 30 : 0;
        $score += !$record->is_external ? 100000 : 0; // Relevant member listings replace imports as supply grows.
        $score += $record->delivery_mode === 'global' ? 10 : 0;
        $score += (float) ($record->budget_max ?? $record->price ?? 0) > 0 ? 15 : 0;
        $score += mb_strlen(strip_tags((string) $record->description)) >= 120 ? 10 : 0;
        $score += $record->external_provider_name ? 10 : 0;
        // Default English shortlist for Nigeria; other-language listings remain searchable.
        if ($country === 'NG' && preg_match('/buscamos|estamos en b[úu]squeda|requisitos|experiencia en|procuramos|estamos buscando/iu', strip_tags((string)$record->description))) $score -= 2000;
        $date = $record->published_at ?: $record->created_at;
        $score += $date ? max(0, 168 - $date->diffInHours(now())) * 10 : 0;
        return $score;
    }
}
