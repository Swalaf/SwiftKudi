<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class JobicyFeed
{
    public function fetch(int $limit = 100): array
    {
        $response = Http::acceptJson()->timeout(30)->retry(2, 500)
            ->get(config('marketplace.feeds.jobicy.url'), [
                'count' => max(1, min($limit, 100)),
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Jobicy returned HTTP '.$response->status().'.');
        }

        $records = $response->json('jobs');
        if (!is_array($records)) {
            throw new RuntimeException('Jobicy returned an unexpected response.');
        }

        return array_map(fn (array $job) => $this->map($job), $records);
    }

    private function map(array $job): array
    {
        $types = array_map('strtolower', (array) ($job['jobType'] ?? []));
        $type = collect($types)->first(fn ($value) => in_array($value, ['full-time', 'part-time', 'contract', 'internship'], true));
        $level = strtolower((string) ($job['jobLevel'] ?? ''));

        return [
            'reference' => (string) ($job['id'] ?? $job['url'] ?? ''),
            'title' => (string) ($job['jobTitle'] ?? ''),
            'description' => (string) ($job['jobDescription'] ?? ''),
            'source_url' => (string) ($job['url'] ?? ''),
            'contact_url' => (string) ($job['url'] ?? ''),
            'provider_name' => (string) ($job['companyName'] ?? ''),
            'location' => (string) ($job['jobGeo'] ?? 'Worldwide'),
            'currency_code' => (string) ($job['salaryCurrency'] ?? 'USD'),
            'price_min' => (float) ($job['annualSalaryMin'] ?? $job['salaryMin'] ?? 0),
            'price_max' => (float) ($job['annualSalaryMax'] ?? $job['salaryMax'] ?? 0),
            'delivery_mode' => in_array(strtolower(trim((string) ($job['jobGeo'] ?? ''))), ['anywhere', 'worldwide', 'global'], true) ? 'global' : 'remote',
            'job_type' => $type ?: 'contract',
            'experience_level' => str_contains($level, 'senior') || str_contains($level, 'expert') ? 'expert' : (str_contains($level, 'entry') || str_contains($level, 'junior') ? 'entry' : 'intermediate'),
            'opportunity_kind' => 'job',
            'contact_policy' => 'provider_application',
            'origin' => 'external',
            'posted_at' => $job['pubDate'] ?? null,
            'industry' => $job['jobIndustry'] ?? [],
        ];
    }
}
