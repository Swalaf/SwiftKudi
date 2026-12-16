<?php

namespace App\Services;

use App\Models\OpportunityCandidate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * End-to-end collection of funding notices from the sources in config/opportunity-sources.php:
 *  - opportunity websites' RSS feeds (several pages back), plus the post itself for new notices
 *    so the deadline and the full rules can be read, where robots.txt allows it;
 *  - Grants.gov (US federal grants API) with each grant's synopsis;
 *  - the EU Funding & Tenders portal (open and upcoming calls).
 * Rows come back in OpportunityCollector's format; text already collected is reused, so each
 * post or grant is read once, not on every pass.
 */
class FundingFeeds
{
    private const UA = 'SwiftKudiOpportunityBot/1.0 (+https://swiftkudi.com)';

    public function fetch(array $source, callable $checkRobots): array
    {
        return match ($source['adapter']) {
            'grantsgov' => $this->grantsGov($source),
            'eufunding' => $this->euFunding($source),
            default => $this->rss($source, $checkRobots),
        };
    }

    /** Website feeds: newest pages first, then the post itself for notices not read before. */
    private function rss(array $source, callable $checkRobots): array
    {
        $checkRobots($source['url']);
        $delay = (int) ($source['crawl_delay'] ?? 1);
        $readPosts = ($source['read_posts'] ?? true) && $delay <= 30;
        $budget = (int) ($source['max_posts'] ?? 40);
        $known = $this->known($source['key'] ?? null);
        $items = [];

        for ($page = 1; $page <= max(1, (int) ($source['max_pages'] ?? 1)); $page++) {
            if ($page > 1) {
                sleep(max(1, $delay));
            }
            $response = $this->get($page === 1 ? $source['url'] : $source['url'].'?paged='.$page);
            if (!$response || !$response->successful()) {
                break; // past the last page, or the site is busy: keep what we have
            }
            $body = $response->body();
            if (strlen($body) > 6_000_000 || stripos($body, '<!DOCTYPE') !== false || stripos($body, '<!ENTITY') !== false) {
                break;
            }
            $xml = @simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if (!$xml || !isset($xml->channel->item)) {
                break;
            }
            foreach ($xml->channel->item as $entry) {
                $reference = (string) ($entry->guid ?: $entry->link);
                $link = (string) $entry->link;
                $encoded = (string) ($entry->children('content', true)->encoded ?? '');
                $text = $this->clean($encoded !== '' ? $encoded : (string) $entry->description);

                $read = !empty($known[$reference]['post_read']);
                // Where to apply: the organiser's own link inside the article, never the blog itself.
                $apply = $known[$reference]['apply_url'] ?? $this->applyLink($encoded !== '' ? $encoded : (string) $entry->description, $link);
                if ($read) {
                    $text = $known[$reference]['description'] ?? $text;
                } elseif ($readPosts && $budget > 0 && !$this->deadlineIn($text) && $this->sameSite($link, $source['url'])) {
                    $budget--;
                    sleep(max(1, $delay));
                    $full = $this->post($link, $checkRobots);
                    $read = $full !== null;
                    $text = $full ?: $text;
                    $apply = $apply ?: $this->lastApply;
                }

                $items[] = [
                    'reference' => $reference,
                    'title' => trim(html_entity_decode((string) $entry->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                    'source_url' => $link,
                    'description' => Str::limit($text, 6000, ''),
                    'post_read' => $read,
                    'apply_url' => $apply,
                    'posted_at' => (string) $entry->pubDate,
                    'expires_at' => optional($this->deadlineIn($text))->toDateTimeString(),
                    'opportunity_kind' => 'funding',
                    'provider_name' => $source['name'],
                    'delivery_mode' => 'remote',
                ];
            }
        }

        return $items;
    }

    /** US federal grants: every posted or forecast grant, with its synopsis read once. */
    private function grantsGov(array $source): array
    {
        $known = $this->known($source['key'] ?? null);
        $budget = (int) ($source['max_details'] ?? 150);
        $rows = [];
        $start = 0;
        do {
            $data = Http::withHeaders(['User-Agent' => self::UA])->timeout(60)
                ->post('https://api.grants.gov/v1/api/search2', ['rows' => 1000, 'startRecordNum' => $start, 'oppStatuses' => 'forecasted|posted'])
                ->throw()->json('data') ?? [];
            $hits = $data['oppHits'] ?? [];
            foreach ($hits as $hit) {
                $id = (string) $hit['id'];
                $close = $this->usDate($hit['closeDate'] ?? '');
                if (!$close || $close->year > 2037) {
                    continue; // no closing date yet, or one the database's date column cannot hold
                }
                $synopsis = $known[$id]['description'] ?? null;
                $eligibility = $known[$id]['eligibility'] ?? null;
                $amount = $known[$id]['award_ceiling'] ?? null;
                if ($synopsis === null && $budget > 0) {
                    $budget--;
                    [$synopsis, $eligibility, $amount] = $this->grantsGovDetail($id);
                }
                $rows[] = [
                    'reference' => $id,
                    'title' => trim(html_entity_decode((string) $hit['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                    'source_url' => 'https://www.grants.gov/search-results-detail/'.$id,
                    'description' => (string) $synopsis,
                    'eligibility' => $eligibility,
                    'award_ceiling' => $amount,
                    'official_reference' => 'Grants.gov '.$hit['number'],
                    'region' => 'us',
                    'posted_at' => optional($this->usDate($hit['openDate'] ?? ''))->toDateTimeString(),
                    'expires_at' => $close->endOfDay()->toDateTimeString(),
                    'opportunity_kind' => 'funding',
                    'provider_name' => $hit['agency'] ?? 'US Government',
                    'delivery_mode' => 'remote',
                ];
            }
            $start += count($hits);
        } while ($hits && $start < (int) ($data['hitCount'] ?? 0) && $start < 5000);

        return $rows;
    }

    private function grantsGovDetail(string $id): array
    {
        try {
            $d = Http::withHeaders(['User-Agent' => self::UA])->timeout(30)
                ->post('https://api.grants.gov/v1/api/fetchOpportunity', ['opportunityId' => (int) $id])->json('data') ?? [];
            $syn = $d['synopsis'] ?? $d['forecast'] ?? [];
            $eligible = collect($syn['applicantTypes'] ?? [])->pluck('description')->filter()->implode('; ');
            $ceiling = (int) preg_replace('/\D/', '', (string) ($syn['awardCeiling'] ?? ''));
            return [
                Str::limit($this->clean((string) ($syn['synopsisDesc'] ?? $syn['forecastDesc'] ?? '')), 6000, ''),
                trim($eligible.' '.$this->clean((string) ($syn['applicantEligibilityDesc'] ?? ''))) ?: null,
                $ceiling > 0 ? 'US$'.number_format($ceiling) : null,
            ];
        } catch (\Throwable $e) {
            return ['', null, null];
        }
    }

    /** EU Funding & Tenders portal: open and forthcoming calls for proposals. */
    private function euFunding(array $source): array
    {
        $rows = [];
        $query = json_encode(['bool' => ['must' => [
            ['terms' => ['type' => ['1', '2', '8']]],
            ['terms' => ['status' => ['31094501', '31094502']]],
        ]]]);
        for ($page = 1; $page <= 80; $page++) {
            try {
                $data = Http::withHeaders(['User-Agent' => self::UA])->timeout(150)
                    ->attach('query', $query, null, ['Content-Type' => 'application/json'])
                    ->attach('languages', '["en"]', null, ['Content-Type' => 'application/json'])
                    ->post('https://api.tech.ec.europa.eu/search-api/prod/rest/search?apiKey=SEDIA&text=***&pageSize=50&pageNumber='.$page)
                    ->throw()->json();
            } catch (\Throwable $e) {
                if ($page === 1) {
                    throw $e;
                }
                break; // keep the pages already read; the rest come on the next pass
            }
            $results = $data['results'] ?? [];
            foreach ($results as $r) {
                $m = $r['metadata'] ?? [];
                $deadline = collect($m['deadlineDate'] ?? [])->map(fn ($d) => $this->date($d))->filter()->sort()
                    ->first(fn ($d) => $d->isFuture());
                $title = trim((string) (($m['callTitle'][0] ?? null) ?: ($m['title'][0] ?? '')));
                if (!$deadline || $deadline->year > 2037 || $title === '') {
                    continue;
                }
                $opens = $this->date($m['startDate'][0] ?? null);
                $topic = trim((string) ($m['title'][0] ?? ''));
                $rows[] = [
                    'reference' => (string) ($m['identifier'][0] ?? $r['reference'] ?? md5($r['url'] ?? $title)).'|'.md5($title),
                    'title' => $title,
                    'source_url' => (string) ($r['url'] ?? 'https://ec.europa.eu/info/funding-tenders/opportunities/portal/'),
                    'description' => Str::limit(trim(($topic !== $title ? $topic.'. ' : '').$this->clean((string) ($m['descriptionByte'][0] ?? ''))), 6000, ''),
                    'official_reference' => 'EU call '.($m['identifier'][0] ?? ''),
                    'region' => 'eu',
                    // Upcoming calls open in the future; the collector rejects future dates, so keep it aside.
                    'posted_at' => $opens && $opens->isPast() ? $opens->toDateTimeString() : null,
                    'opens_at' => $opens && $opens->isFuture() ? $opens->toDateString() : null,
                    'expires_at' => $deadline->toDateTimeString(),
                    'opportunity_kind' => 'funding',
                    'provider_name' => 'European Commission',
                    'delivery_mode' => 'remote',
                ];
            }
            if (count($results) < 50) {
                break;
            }
        }

        return $rows;
    }

    /** The organiser's apply link found by the last post() call. */
    private ?string $lastApply = null;

    /** Read one post: the article body only, as plain text (its apply link goes to $lastApply). */
    private function post(string $url, callable $checkRobots): ?string
    {
        $this->lastApply = null;
        try {
            $checkRobots($url);
            $response = $this->get($url);
            if (!$response || !$response->successful() || strlen($response->body()) > 3_000_000) {
                return null;
            }
            $html = preg_replace('#<(script|style|noscript|nav|footer|aside|form)\b.*?</\1>#is', ' ', $response->body());
            foreach (['#<div[^>]+class="[^"]*\b(entry-content|post-content|td-post-content|article-content|single-content)\b[^"]*"[^>]*>(.*)#is', '#<article\b[^>]*>(.*?)</article>#is'] as $pattern) {
                if (preg_match($pattern, $html, $m)) {
                    $body = end($m);
                    // Stop at the comments / related-posts area that follows most WordPress articles.
                    $body = preg_split('#<(div|section)[^>]+(id|class)="[^"]*\b(comments|related|jp-relatedposts|sharedaddy|post-tags)\b#i', $body)[0];
                    $this->lastApply = $this->applyLink($body, $url);
                    $text = $this->clean($body);
                    if (strlen($text) > 200) {
                        return Str::limit($text, 6000, '');
                    }
                }
            }
        } catch (\Throwable $e) {
            // Robots rule or network problem: keep the feed excerpt.
        }
        return null;
    }

    /**
     * Finds the organiser's application link in an article: the first outside link whose text or
     * address says apply / register / official website. Links back to the blog itself, social
     * networks, share buttons and other opportunity blogs are skipped.
     */
    public function applyLink(string $html, string $pageUrl): ?string
    {
        $base = fn ($u) => preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST)));
        $own = $base($pageUrl);
        $skip = '/(^|\.)(facebook|fb|twitter|x|t|linkedin|instagram|youtube|youtu|pinterest|whatsapp|wa|telegram|tiktok|reddit|tumblr|addtoany|sharethis|feedburner|gravatar|wordpress|wp|bit|amzn|amazon|opportunitiesforafricans|opportunitydesk|opportunitiescircle|opportunitiescorners|scholars4dev|afterschoolafrica|youthop|scholarshipregion)\.[a-z.]+$/i';
        $best = null;
        if (!preg_match_all('#<a\b[^>]*\bhref\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $links, PREG_SET_ORDER)) {
            return null;
        }
        foreach ($links as [, $href, $label]) {
            $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $host = $base($href);
            if (!preg_match('#^https?://#i', $href) || preg_match('#.https?://#i', $href) || !filter_var($href, FILTER_VALIDATE_URL) || $host === '' || $host === $own || preg_match($skip, $host) || preg_match('#\.(jpe?g|png|gif|webp|svg)(\?|$)#i', $href)) {
                continue;
            }
            $label = trim(html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (preg_match('/\b(apply|application|register|registration|submit|nominat|enrol|official (web)?(site|page)|programme (web)?site|program (web)?site|call (page|document)|visit (the )?(official )?(web)?site)\b/i', $label)
                || preg_match('#/(apply|application|register|registration|forms?)\b|forms\.gle|docs\.google\.com/forms|airtable\.com|typeform\.com|smapply|submittable|fluxx|grants?\.#i', $href)) {
                return Str::limit($href, 2000, '');
            }
            if (!$best && preg_match('/\b(more (details|information|info)|learn more|find out more|click here|here|website|details)\b/i', $label)) {
                $best = Str::limit($href, 2000, '');
            }
        }
        return $best;
    }

    /** Payload fields already collected for a source, by reference, so nothing is fetched twice. */
    private function known(?string $key): array
    {
        if (!$key) {
            return [];
        }
        return OpportunityCandidate::where('source_key', $key)->get(['reference', 'payload'])
            ->mapWithKeys(fn ($c) => [$c->reference => array_filter((array) $c->payload, fn ($v) => $v !== null && $v !== '')])
            ->all();
    }

    public function deadlineIn(string $text): ?Carbon
    {
        $date = '([A-Za-z]{3,9}\.?\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}|\d{1,2}(?:st|nd|rd|th)?\s+(?:of\s+)?[A-Za-z]{3,9}\.?,?\s+\d{4}|\d{4}-\d{2}-\d{2})';
        $label = '(?:application\s+)?(?:deadline|closing\s+date|due\s+date|apply\s+(?:by|before)|applications?\s+close[sd]?(?:\s+on)?|submission\s+deadline)';
        if (!preg_match('/'.$label.'(?:\s+for\s+\w+)?(?:\s+is)?\s*:?\s*(?:[A-Za-z]+day,?\s+)?'.$date.'/i', $text, $m)) {
            return null;
        }
        try {
            $d = Carbon::parse(preg_replace(['/(\d)(st|nd|rd|th)/i', '/\bof\s+/i', '/\./'], ['$1', '', ''], str_replace(',', '', $m[1])))->endOfDay();
            return $d->year >= 2020 && $d->year <= now()->year + 3 ? $d : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function get(string $url)
    {
        try {
            return Http::withHeaders(['User-Agent' => self::UA, 'Accept' => 'application/rss+xml, application/xml;q=0.9, text/html;q=0.8'])
                ->withOptions(['allow_redirects' => ['max' => 2, 'strict' => true, 'protocols' => ['https']]])
                ->timeout(30)->get($url);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function sameSite(string $link, string $feed): bool
    {
        $host = fn ($u) => preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST));
        return $host($link) !== '' && $host($link) === $host($feed);
    }

    private function clean(string $html): string
    {
        $html = preg_replace('#<(br|/p|/li|/h\d|/div)\b[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace(['/[ \t\x{00A0}]+/u', '/\n\s*\n+/'], [' ', "\n"], $text);
        return trim(preg_replace('/The post .{0,200} appeared first on .*$/s', '', $text));
    }

    private function usDate(string $value): ?Carbon
    {
        try {
            return $value !== '' ? Carbon::createFromFormat('m/d/Y', $value)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function date($value): ?Carbon
    {
        try {
            return blank($value) ? null : Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
