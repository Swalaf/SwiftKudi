<?php

namespace App\Services;

use App\Models\Investor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Worldwide investors from Wikidata's public query service (CC0 data): every item typed as a
 * venture capital firm, private equity firm, accelerator, incubator, sovereign wealth fund or
 * development bank, with country, city, website and founding year. Run weekly; firms that leave
 * Wikidata drop off the list after 45 days (Investor::listed).
 */
class InvestorCollector
{
    private const ENDPOINT = 'https://query.wikidata.org/sparql';
    private const UA = 'SwiftKudiInvestorBot/1.0 (+https://swiftkudi.com; investor directory)';

    /** Wikidata patterns per type. The first match wins when an item fits several. */
    private const CLASSES = [
        'vc' => ['?f wdt:P31/wdt:P279* wd:Q3487908', '?f wdt:P452 wd:Q219409'],
        'accelerator' => ['?f wdt:P31/wdt:P279* wd:Q4086495'],
        'incubator' => ['?f wdt:P31/wdt:P279* wd:Q1132207'],
        'pe' => ['?f wdt:P31/wdt:P279* wd:Q5418962', '?f wdt:P452 wd:Q476115'],
        'sovereign' => ['?f wdt:P31/wdt:P279* wd:Q1061648'],
        'development' => ['?f wdt:P31/wdt:P279* wd:Q5266746'],
    ];

    public function collect(): array
    {
        $seen = [];
        $counts = [];
        $failed = [];
        $counts['curated'] = $this->curated();
        foreach (self::CLASSES as $type => $patterns) {
            $counts[$type] = 0;
            foreach ($patterns as $pattern) {
                try {
                    $rows = $this->query($pattern);
                } catch (\Throwable $e) {
                    $failed[] = $type; // the endpoint was busy: the next weekly pass fills it in
                    continue;
                }
                foreach ($rows as $row) {
                    $id = $row['id'];
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $counts[$type]++;
                    $this->save($type, $row);
                }
                usleep(500_000); // be gentle with the public endpoint
            }
        }
        return ['total' => count($seen)] + $counts + ($failed ? ['failed' => array_values(array_unique($failed))] : []);
    }

    /** Our own list of African investors (config/investors-africa.php); skipped when Wikidata already has the firm. */
    public function curated(): int
    {
        $n = 0;
        foreach (config('investors-africa', []) as [$name, $type, $city, $website, $about]) {
            if (Investor::where('source', '!=', 'curated')->whereRaw('LOWER(name) = ?', [Str::lower($name)])->exists()) {
                continue;
            }
            Investor::updateOrCreate(['source' => 'curated', 'source_id' => Str::limit(Str::slug($name), 40, '')], [
                'name' => $name, 'slug' => Str::slug($name), 'type' => $type, 'description' => $about,
                'city' => $city, 'country' => $city ? 'Nigeria' : null, 'country_code' => $city ? 'NG' : null,
                'website' => $website, 'last_seen_at' => now(),
            ]);
            $n++;
        }
        return $n;
    }

    private function query(string $pattern): array
    {
        $sparql = <<<SPARQL
SELECT ?f (SAMPLE(?label) AS ?name) (SAMPLE(?desc) AS ?about) (SAMPLE(?countryLabel) AS ?country)
       (SAMPLE(?iso) AS ?code) (SAMPLE(?cityLabel) AS ?city) (SAMPLE(?site) AS ?website)
       (SAMPLE(?li) AS ?linkedin) (SAMPLE(?x) AS ?xh) (MIN(YEAR(?inc)) AS ?founded) (MAX(?aum) AS ?assets)
WHERE {
  {$pattern} .
  ?f rdfs:label ?label FILTER(LANG(?label) = "en")
  FILTER NOT EXISTS { ?f wdt:P576 ?dissolved }
  OPTIONAL { ?f schema:description ?desc FILTER(LANG(?desc) = "en") }
  OPTIONAL { ?f wdt:P17 ?c . ?c rdfs:label ?countryLabel FILTER(LANG(?countryLabel) = "en") OPTIONAL { ?c wdt:P297 ?iso } }
  OPTIONAL { ?f wdt:P159 ?hq . ?hq rdfs:label ?cityLabel FILTER(LANG(?cityLabel) = "en") }
  OPTIONAL { ?f wdt:P856 ?site }
  OPTIONAL { ?f wdt:P4264 ?li }
  OPTIONAL { ?f wdt:P2002 ?x }
  OPTIONAL { ?f wdt:P571 ?inc }
  OPTIONAL { ?f wdt:P4103 ?aum }
}
GROUP BY ?f
SPARQL;
        $response = Http::withHeaders(['User-Agent' => self::UA, 'Accept' => 'application/sparql-results+json'])
            ->timeout(120)->retry(3, 15000, null, false)->asForm()->post(self::ENDPOINT, ['query' => $sparql]);
        if (!$response->successful()) {
            throw new RuntimeException('Wikidata returned HTTP '.$response->status());
        }
        return collect($response->json('results.bindings') ?? [])->map(fn ($b) => [
            'id' => basename($b['f']['value']),
            'name' => $b['name']['value'] ?? null,
            'about' => $b['about']['value'] ?? null,
            'country' => $b['country']['value'] ?? null,
            'code' => $b['code']['value'] ?? null,
            'city' => $b['city']['value'] ?? null,
            'website' => $b['website']['value'] ?? null,
            'linkedin' => $b['linkedin']['value'] ?? null,
            'x' => $b['xh']['value'] ?? null,
            'founded' => $b['founded']['value'] ?? null,
            'assets' => $b['assets']['value'] ?? null,
        ])->filter(fn ($r) => $r['name'] && !preg_match('/^Q\d+$/', $r['name']))->values()->all();
    }

    private function save(string $type, array $r): void
    {
        $website = filter_var($r['website'], FILTER_VALIDATE_URL) && in_array(parse_url($r['website'], PHP_URL_SCHEME), ['http', 'https'], true) ? $r['website'] : null;
        Investor::updateOrCreate(['source' => 'wikidata', 'source_id' => $r['id']], [
            'name' => Str::limit($r['name'], 200, ''),
            'slug' => Str::limit(Str::slug($r['name']), 120, '') ?: 'investor',
            'type' => $type,
            'description' => $r['about'] ? Str::limit(Str::ucfirst($r['about']), 300, '') : null,
            'country' => $r['country'],
            'country_code' => $r['code'] && strlen($r['code']) === 2 ? strtoupper($r['code']) : null,
            'city' => $r['city'] && $r['city'] !== $r['country'] ? Str::limit($r['city'], 120, '') : null,
            'website' => $website ? Str::limit($website, 300, '') : null,
            'linkedin' => $r['linkedin'] ? Str::limit($r['linkedin'], 150, '') : null,
            'x_handle' => $r['x'] ? Str::limit($r['x'], 80, '') : null,
            'founded' => is_numeric($r['founded']) && $r['founded'] > 1600 && $r['founded'] <= now()->year ? (int) $r['founded'] : null,
            'aum_usd' => is_numeric($r['assets']) && $r['assets'] > 0 && $r['assets'] < 1e15 ? (int) $r['assets'] : null,
            'last_seen_at' => now(),
        ]);
    }
}
