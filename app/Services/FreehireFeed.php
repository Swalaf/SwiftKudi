<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FreehireFeed
{
    public function fetch(int $limit = 100, int $offset = 0): array
    {
        $response = Http::acceptJson()->timeout(30)->retry(2, 500)
            ->get(config('marketplace.feeds.freehire.url'), [
                'limit' => max(1, min($limit, 250)),
                'offset' => max(0, $offset),
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Freehire returned HTTP '.$response->status().'.');
        }

        $records = $response->json('data');
        if (!is_array($records)) {
            throw new RuntimeException('Freehire returned an unexpected response.');
        }

        return array_map(fn (array $job) => $this->map($job), $records);
    }

    private function map(array $job): array
    {
        $country = strtoupper((string) ($job['countries'][0] ?? ''));
        $location = trim((string) ($job['location'] ?? ''));
        $enrichment = is_array($job['enrichment'] ?? null) ? $job['enrichment'] : [];
        $employment = str_replace('_', '-', (string) ($enrichment['employment_type'] ?? ''));

        return [
            'reference' => (string) ($job['external_id'] ?? $job['public_slug'] ?? ''),
            'title' => (string) ($job['title'] ?? ''),
            'description' => (string) ($job['description'] ?? ''),
            'source_url' => (string) ($job['url'] ?? ''),
            'contact_url' => (string) ($job['url'] ?? ''),
            'provider_name' => (string) ($job['company'] ?? ''),
            'allowed_countries' => array_values(array_filter((array) ($job['countries'] ?? []), fn ($code) => is_string($code) && preg_match('/^[A-Z]{2}$/i', $code))),
            'country_code' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
            'region' => $job['regions'][0] ?? null,
            'city' => $job['cities'][0] ?? null,
            'location' => $location ?: null,
            'currency_code' => 'USD',
            'delivery_mode' => str_contains(strtolower($location), 'remote') ? 'remote' : 'local',
            'job_type' => in_array($employment, ['full-time', 'part-time', 'contract', 'internship'], true) ? $employment : 'contract',
            'opportunity_kind' => 'job',
            'contact_policy' => 'provider_application',
            'origin' => 'external',
            'skills' => $job['skills'] ?? [],
            'posted_at' => $job['posted_at'] ?? null,
            'upstream_source' => $job['source'] ?? null,
        ];
    }
}
