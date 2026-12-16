<?php

namespace App\Services;

use App\Models\Job;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Nigerian jobs from MyJobMag's public RSS feed. The feed leaves out each job's "Method of
 * Application", so new jobs get one visit to their public job page (/job/<slug>, allowed by
 * robots.txt) to read the employer's application email or phone. Listings link back to MyJobMag.
 */
class MyJobMagFeed
{
    private const UA = 'SwiftKudiJobs/1.0 (+https://swiftkudi.com/copyright)';

    /** @return array<int, array> importer items */
    public function fetch(int $limit = 100, int $pageFetches = 60): array
    {
        $response = Http::withHeaders(['User-Agent' => self::UA])->timeout(30)->retry(2, 1000)
            ->get(config('marketplace.feeds.myjobmag.url'));
        if (!$response->successful()) {
            throw new RuntimeException('MyJobMag returned HTTP ' . $response->status() . '.');
        }

        $xml = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        if (!$xml || !isset($xml->channel->item)) {
            throw new RuntimeException('MyJobMag returned an unexpected feed.');
        }

        $items = [];
        foreach ($xml->channel->item as $entry) {
            if (count($items) >= $limit) break;
            $link = trim((string) $entry->link);
            $reference = preg_match('/[?&]id=(\d+)/', $link, $m) ? $m[1] : trim((string) $entry->guid);
            if ($reference === '' || $link === '') continue;

            $existing = Job::where('source_name', 'MyJobMag')->where('source_reference', $reference)->first();
            if ($existing) {
                [$sourceUrl, $application, $facts] = [$existing->source_url, $this->applicationFromMetadata($existing->source_metadata ?? []), [
                    'company' => $existing->external_provider_name, 'city' => $existing->city, 'region' => $existing->region,
                    'type' => $existing->job_type, 'valid_through' => optional($existing->source_expires_at)->toIso8601String(),
                ]];
            } else {
                [$sourceUrl, $application, $facts] = $pageFetches-- > 0 ? $this->jobPage($link) : [null, '', []];
            }
            if (!$sourceUrl) continue; // page not read yet; picked up next run

            $items[] = $this->map($entry, $reference, $sourceUrl, $application, $facts);
        }

        return $items;
    }

    /** Public job page: canonical URL and the "Method of Application" text. */
    private function jobPage(string $link): array
    {
        sleep(3); // one page at a time, a few seconds apart; each job's page is read once
        try {
            $page = Http::withHeaders(['User-Agent' => self::UA])->timeout(25)->get($link);
        } catch (\Throwable $e) {
            return [null, '', []];
        }
        if (!$page->successful()) return [null, '', []];

        $url = (string) ($page->effectiveUri() ?? $link);
        if (!preg_match('#^https://(www\.)?myjobmag\.com/job/#i', $url)) {
            $url = preg_match('#<link rel="canonical" href="([^"]+)"#i', $page->body(), $c) ? html_entity_decode($c[1]) : $link;
        }

        $html = $page->body();
        $start = stripos($html, 'Method of Application');
        $application = '';
        if ($start !== false) {
            $chunk = substr($html, $start, 6000);
            $chunk = preg_split('/Build your CV|<script|class="tg-subscribe"|Save\s*<\/|Report job/i', $chunk)[0];
            // Keep mailto/tel targets, which pages sometimes show only as link text.
            $chunk = preg_replace('#<a[^>]+href="(?:mailto|tel):([^"?]+)[^"]*"[^>]*>#i', ' $1 ', $chunk);
            $application = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($chunk), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $application = Str::limit(preg_replace('/^Method of Application\s*/i', '', $application), 800);
            // MyJobMag's own addresses are not the employer's.
            $application = preg_replace('/[\w.+-]+@(?:[\w-]+\.)*myjobmag\.com/i', '', $application);
        }

        return [$url, $application, $this->facts($html)];
    }

    /** Company, place, type and closing date from the page's JobPosting data (the feed's company field is unreliable). */
    private function facts(string $html): array
    {
        if (!preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $blocks)) return [];
        foreach ($blocks[1] as $json) {
            $data = json_decode(html_entity_decode(trim($json)), true);
            foreach (isset($data['@type']) ? [$data] : (array) ($data['@graph'] ?? $data ?? []) as $node) {
                if (!is_array($node) || ($node['@type'] ?? null) !== 'JobPosting') continue;
                $place = $node['jobLocation'][0]['address'] ?? $node['jobLocation']['address'] ?? [];
                $type = strtolower(str_replace(['_', ' '], '-', (string) (is_array($node['employmentType'] ?? null) ? ($node['employmentType'][0] ?? '') : ($node['employmentType'] ?? ''))));
                return array_filter([
                    'company' => trim((string) ($node['hiringOrganization']['name'] ?? '')) ?: null,
                    'city' => trim((string) ($place['addressLocality'] ?? '')) ?: null,
                    'region' => trim((string) ($place['addressRegion'] ?? '')) ?: null,
                    'type' => in_array($type, ['full-time', 'part-time', 'contract', 'internship'], true) ? $type : null,
                    'valid_through' => $node['validThrough'] ?? null,
                ]);
            }
        }
        return [];
    }

    private function applicationFromMetadata(array $meta): string
    {
        return trim(implode(' ', array_filter([
            !empty($meta['contact_email']) ? 'Email: ' . $meta['contact_email'] : null,
            !empty($meta['contact_phone']) ? 'Phone: ' . $meta['contact_phone'] : null,
            !empty($meta['contact_whatsapp']) ? 'WhatsApp: ' . $meta['contact_whatsapp'] : null,
        ])));
    }

    private function map(\SimpleXMLElement $entry, string $reference, string $sourceUrl, string $application, array $facts): array
    {
        $title = trim((string) ($entry->position ?: $entry->title));
        // The feed's <company> and <industry> belong to a neighbouring job; the title's "X at Company" is right.
        $fromTitle = preg_match('/\s+at\s+(.+)$/u', trim((string) $entry->title), $t) ? trim($t[1]) : null;
        $company = $facts['company'] ?? $fromTitle;
        $location = trim(implode(', ', array_filter([$facts['city'] ?? null, $facts['region'] ?? null]))) ?: trim((string) $entry->location);
        $remote = (bool) preg_match('/remote/i', $location . ' ' . $title);
        $text = trim((string) $entry->description);
        $kind = preg_match('/\b(intern(ship)?|industrial training|SIWES)\b/i', $title) ? 'internship'
            : (preg_match('/\b(part[- ]time)\b/i', $title . ' ' . $text) ? 'part-time'
            : (preg_match('/\b(contract|temporary|freelance)\b/i', $title) ? 'contract' : 'full-time'));

        return [
            'reference' => $reference,
            'title' => $title,
            'description' => $text,
            // Read only for the employer's contact; the importer never stores this text.
            'application_text' => $application,
            'source_url' => $sourceUrl,
            'provider_name' => $company ?: null,
            'allowed_countries' => ['NG'],
            'country_code' => 'NG',
            'city' => $remote ? null : (Str::limit((string) ($facts['city'] ?? (preg_split('/[,\/]/', $location)[0] ?? '')), 80, '') ?: null),
            'region' => $facts['region'] ?? null,
            'location' => $location ?: 'Nigeria',
            'currency_code' => 'NGN',
            'delivery_mode' => $remote ? 'remote' : 'local',
            'job_type' => $facts['type'] ?? $kind,
            'opportunity_kind' => 'job',
            'origin' => 'external',
            'posted_at' => trim((string) $entry->pubDate) ?: null,
            'expires_at' => trim((string) $entry->expiryDate) ?: ($facts['valid_through'] ?? null),
        ];
    }
}
