<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WooCommerceProductFeed
{
    public function fetch(string $storeUrl, int $limit = 100): array
    {
        $storeUrl = rtrim($storeUrl, '/');
        if (!filter_var($storeUrl, FILTER_VALIDATE_URL)) throw new RuntimeException('Store URL is invalid.');
        $response = Http::acceptJson()->timeout(30)->retry(2, 500)->get($storeUrl.'/wp-json/wc/store/v1/products', ['per_page' => max(1, min($limit, 100))]);
        if (!$response->successful()) throw new RuntimeException('WooCommerce Store API returned HTTP '.$response->status().'.');
        $host = parse_url($storeUrl, PHP_URL_HOST) ?: 'WooCommerce store';
        return array_map(function (array $product) use ($host) {
            $prices = (array) ($product['prices'] ?? []); $minor = 10 ** (int) ($prices['currency_minor_unit'] ?? 2);
            return [
                'reference' => (string) ($product['id'] ?? ''), 'title' => (string) ($product['name'] ?? ''),
                'description' => strip_tags((string) ($product['description'] ?? $product['short_description'] ?? '')),
                'source_url' => (string) ($product['permalink'] ?? ''), 'contact_url' => (string) ($product['permalink'] ?? ''),
                'provider_name' => $host, 'currency_code' => $prices['currency_code'] ?? 'USD',
                'price' => ((float) ($prices['regular_price'] ?? $prices['price'] ?? 0)) / $minor,
                'sale_price' => !empty($prices['sale_price']) ? ((float) $prices['sale_price']) / $minor : null,
                'tags' => array_values(array_filter(array_map(fn ($tag) => $tag['name'] ?? null, (array) ($product['tags'] ?? [])))),
                'origin' => 'partner', 'delivery_mode' => 'global',
            ];
        }, (array) $response->json());
    }
}
