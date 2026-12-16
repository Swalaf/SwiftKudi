<?php

namespace App\Services;

use App\Models\OpportunityCandidate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Open funding worldwide (grants, fellowships, scholarships, competitions, accelerators) built
 * from the collected funding notices. Every notice with a future deadline is listed and labelled
 * with who can apply (open to Nigerians, international, US, EU or other countries); roundups and
 * articles are left out, and the same programme from two sources appears once.
 * Each one links to where it is applied for: the organiser's own page (official portals such as the EU
 * and Grants.gov, or the apply link inside the article), or the full notice when no apply link was found.
 */
class FundingCatalog
{
    public const CACHE_KEY = 'funding:catalog:v3';

    /** @return Collection<int, array> soonest deadline first */
    public function all(): Collection
    {
        return collect(Cache::remember(self::CACHE_KEY, now()->addHours(3), fn () => $this->build()->all()));
    }

    /** Rebuild in the background (scheduler) so visitors never wait for a cold catalogue. */
    public function warm(): int
    {
        $items = $this->build()->all();
        Cache::put(self::CACHE_KEY, $items, now()->addHours(3));
        return count($items);
    }

    public function find(int $id): ?array
    {
        return $this->all()->firstWhere('id', $id);
    }

    public function filter(?string $for = null, ?string $type = null, ?string $where = null): Collection
    {
        $regions = $where ? (config('funding.where.'.$where.'.regions') ?? [$where]) : null;
        return $this->all()
            ->when($for, fn ($items) => $items->where('audience', $for))
            ->when($type, fn ($items) => $items->where('type', $type))
            ->when($regions, fn ($items) => $items->whereIn('region', $regions))
            ->values();
    }

    public function build(): Collection
    {
        $config = config('funding');
        $today = now()->startOfDay();
        $seen = [];

        return OpportunityCandidate::query()
            ->where('kind', 'funding')
            ->whereIn('status', ['pending', 'approved', 'published'])
            ->orderByDesc('published_at')
            ->limit(20000)
            ->get(['id', 'source_key', 'title', 'summary', 'source_url', 'payload', 'deadline', 'published_at'])
            ->map(function (OpportunityCandidate $row) use ($config, $today, &$seen) {
                $title = trim(preg_replace('/^\s*the\s+/i', '', html_entity_decode((string) $row->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $text = trim(html_entity_decode(strip_tags((string) (($row->payload['description'] ?? null) ?: $row->summary)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($title === '' || preg_match($config['skip_title'], $title)) {
                    return null;
                }
                $region = $this->region($row, $title, $text, $config);

                $deadline = $row->deadline ?: $this->deadline($text);
                if (!$deadline || $deadline->lt($today)) {
                    return null;
                }

                // The same programme often arrives from two sources with different wording.
                $words = $this->words($title);
                foreach ($seen[$deadline->toDateString()] ?? [] as $other) {
                    if (count(array_intersect($words, $other)) / max(1, min(count($words), count($other))) >= 0.6) {
                        return null;
                    }
                }
                $seen[$deadline->toDateString()][] = $words;

                $haystack = Str::lower($title.' '.Str::limit($text, 160, '').' '.($row->payload['eligibility'] ?? ''));
                $contact = app(ListingContactExtractor::class)->extract($text);
                $apply = $this->applyUrl($row);

                return [
                    'id' => $row->id,
                    'slug' => Str::limit(Str::slug($title), 80, '') ?: 'funding',
                    'title' => $title,
                    'summary' => $this->summary($text),
                    'deadline' => $deadline->toDateString(),
                    'amount' => $this->amount($title) ?: ($row->payload['award_ceiling'] ?? null) ?: $this->amount(Str::limit($text, 300, '')),
                    'fully_funded' => (bool) preg_match('/fully[- ]funded/i', $title.' '.$text),
                    'type' => $this->match(' '.Str::lower($title).' ', $config['types'], 'grant'),
                    'audience' => $this->match($haystack, $config['audiences'], 'individual'),
                    'contact_email' => $contact['contact_email'] ?? null,
                    'source_name' => $row->payload['provider_name'] ?? null,
                    'region' => $region,
                    'reference' => $row->payload['official_reference'] ?? null,
                    'apply_url' => $apply,
                    // True when apply_url is the organiser's own page, false when it is the full notice.
                    'apply_official' => $apply !== null && ($apply !== $row->source_url || in_array($row->source_key, self::OFFICIAL, true)),
                    'eligibility' => isset($row->payload['eligibility']) ? Str::limit($row->payload['eligibility'], 400) : null,
                    'published_at' => optional($row->published_at)->toDateString(),
                ];
            })
            ->filter()
            ->sortBy('deadline')
            ->values();
    }

    /** Sources that are the funders' own portals: their page is where you apply. */
    private const OFFICIAL = ['eu-funding', 'grants-gov'];

    private function applyUrl(OpportunityCandidate $row): ?string
    {
        $url = in_array($row->source_key, self::OFFICIAL, true) ? $row->source_url : ($row->payload['apply_url'] ?? $row->source_url);
        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    /** Who can apply: nigeria, africa, worldwide, international, us, eu or other (one country/region). */
    private function region(OpportunityCandidate $row, string $title, string $text, array $config): string
    {
        if (in_array($row->payload['region'] ?? null, ['us', 'eu'], true)) {
            return $row->payload['region'];
        }
        $head = $title.' '.Str::limit($text, 600, '');
        if (preg_match('/\bnigeria/i', $head)) {
            return 'nigeria';
        }
        if (preg_match('/\b(africa|african)\b/i', $head)) {
            return 'africa';
        }
        if (preg_match('/\b(worldwide|all countries|all nationalities|international (students|applicants)|global south|developing countries)\b/i', $head)) {
            return 'worldwide';
        }
        if (preg_match($config['other_country'], $title)) {
            return 'other';
        }
        return 'international';
    }

    public function deadline(string $text): ?Carbon
    {
        if ($d = app(FundingFeeds::class)->deadlineIn($text)) {
            return $d;
        }
        if (!preg_match('/deadline(?:\s+for\s+\w+)?(?:\s+is)?\s*:?\s*([A-Za-z]+\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}|\d{1,2}(?:st|nd|rd|th)?\s+[A-Za-z]+,?\s+\d{4})/i', $text, $m)) {
            return null;
        }
        try {
            return Carbon::parse(preg_replace('/(\d)(st|nd|rd|th)/i', '$1', str_replace(',', '', $m[1])))->endOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function amount(string $text): ?string
    {
        return preg_match('/(?:US\$|CAD\s?\$?|\$|€|£|₦)\s?\d[\d,.]*(?:\s?(?:million|m\b|k\b))?/iu', $text, $m) ? trim($m[0]) : null;
    }

    private function summary(string $text): string
    {
        $text = preg_replace('/^\s*(application\s+)?deadline\s*:?\s*.{0,40}?\b\d{4}\b(?:,?\s*(?:at\s*)?\d{1,2}(?:[:.]\d{2})?\s*(?:[ap]\.?m\.?)?\s*(?:\([^)]*\))?\s*(?:UTC|GMT|EST|WAT)?)?\.?\s*/i', '', $text);
        return Str::limit(trim($text), 300);
    }

    private function match(string $haystack, array $groups, string $fallback): string
    {
        foreach ($groups as $key => $group) {
            foreach ($group['words'] as $word) {
                if (str_contains($haystack, $word)) {
                    return $key;
                }
            }
        }
        return $fallback;
    }

    /** Significant words of a title, for spotting the same programme from two sources. */
    private function words(string $title): array
    {
        $t = Str::lower(Str::ascii($title));
        $t = preg_replace(['/\([^)]*\)/', "/'s\b/", '/\b(19|20)\d{2}\b/', '/[^a-z ]+/'], ' ', $t);
        $stop = ['the', 'for', 'of', 'and', 'in', 'to', 'a', 'an', 'programme', 'program', 'young', 'open', 'now', 'applications', 'with', 'from'];
        $words = array_map(fn ($w) => strlen($w) > 4 ? rtrim($w, 's') : $w, preg_split('/\s+/', trim($t)));
        return array_values(array_unique(array_diff(array_filter($words), $stop)));
    }
}
