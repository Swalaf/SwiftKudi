<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenStreetMapFeed
{
    /** Public Overpass API servers, tried in order. */
    private const SERVERS = [
        'https://overpass-api.de/api/interpreter',
        'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
        'https://overpass.private.coffee/api/interpreter',
    ];

    public function fetch(string $bbox, int $limit = 100): array
    {
        if (!preg_match('/^-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?$/', $bbox)) {
            throw new RuntimeException('Bounding box must be south,west,north,east.');
        }
        $limit = max(1, min($limit, 250));
        $query = "[out:json][timeout:55];(nwr[\"office\"]({$bbox});nwr[\"craft\"]({$bbox});nwr[\"shop\"~\"^(tailor|car_repair|hairdresser|beauty|locksmith|electronics_repair|shoemaker)$\"]({$bbox});nwr[\"amenity\"~\"^(clinic|dentist|doctors|veterinary)$\"]({$bbox}););out center tags {$limit};";
        $headers=['User-Agent'=>'SwiftKudi/1.0 (https://swiftkudi.com; marketplace data sync)','Accept'=>'application/json'];
        // The public Overpass servers are often slow or down; a query that takes ~30 s on one
        // answers in ~20 s on another. Try each in turn and keep the first good answer.
        $response=null;
        $problems=[];
        foreach (self::SERVERS as $server) {
            try {
                $response=Http::withHeaders($headers)->timeout(60)->asForm()->post($server,['data'=>$query]);
                if ($response->successful()) {
                    break;
                }
                $problems[]=parse_url($server, PHP_URL_HOST).' HTTP '.$response->status();
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                $problems[]=parse_url($server, PHP_URL_HOST).' timed out';
            }
            $response=null;
        }
        if (!$response) {
            throw new RuntimeException('All OpenStreetMap servers are busy ('.implode('; ', $problems).'). Retrying on the next pass.');
        }
        return array_values(array_filter(array_map(fn ($row) => $this->map((array) $row), (array) $response->json('elements')), fn ($row) => $row !== null));
    }

    private function map(array $row): ?array
    {
        $tags = (array) ($row['tags'] ?? []);
        $name = trim((string) ($tags['name'] ?? $tags['brand'] ?? ''));
        if ($name === '') return null;
        $kind = $tags['office'] ?? $tags['craft'] ?? $tags['shop'] ?? $tags['amenity'] ?? 'local service';
        $kind = str_replace('_', ' ', (string) $kind);
        $type = $row['type'] ?? 'node';
        $id = $row['id'] ?? null;
        if (!$id) return null;
        $sourceUrl = "https://www.openstreetmap.org/{$type}/{$id}";
        $website = $tags['website'] ?? $tags['contact:website'] ?? null;
        if (!is_string($website) || !filter_var($website, FILTER_VALIDATE_URL)) $website = $sourceUrl;
        $city = $tags['addr:city'] ?? $tags['addr:town'] ?? $tags['addr:village'] ?? null;

        return [
            'reference' => "{$type}/{$id}", 'title' => $name.' — '.ucwords($kind),
            'description' => $name.' is listed as a '.strtolower($kind).' provider on OpenStreetMap. Confirm availability and terms with the provider.',
            'source_url' => $sourceUrl, 'contact_url' => $website, 'provider_name' => $name,
            'country_code' => $tags['addr:country'] ?? null, 'region' => $tags['addr:state'] ?? null,
            'city' => $city, 'delivery_mode' => 'local', 'price' => 0, 'delivery_days' => 1,
            'origin' => 'external', 'osm_tags' => $tags,
            'contact_policy'=>'public_business_contact',
            'contact_email'=>$tags['contact:email'] ?? $tags['email'] ?? null,
            'contact_phone'=>$tags['contact:phone'] ?? $tags['phone'] ?? null,
            'contact_whatsapp'=>$tags['contact:whatsapp'] ?? null,
            'provider_kind' => isset($tags['craft']) || in_array($tags['shop'] ?? '',['tailor','car_repair','hairdresser','beauty','locksmith','electronics_repair','shoemaker'],true) ? 'artisan' : 'professional',
        ];
    }
}
