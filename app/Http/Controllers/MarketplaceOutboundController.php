<?php

namespace App\Http\Controllers;

use App\Models\DigitalProduct;
use App\Models\GrowthListing;
use App\Models\Job;
use App\Models\MarketplaceOutboundClick;
use App\Models\ProfessionalService;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceOutboundController extends Controller
{
    private const MODELS = [
        'job' => Job::class,
        'service' => ProfessionalService::class,
        'product' => DigitalProduct::class,
        'growth' => GrowthListing::class,
        'task' => Task::class,
    ];

    public function redirect(Request $request, string $type, int $listing): RedirectResponse
    {
        abort_unless(isset(self::MODELS[$type]), 404);

        /** @var Model $record */
        $record = self::MODELS[$type]::query()->findOrFail($listing);
        abort_unless($record->is_external, 404);
        $listingPage = $this->listingPage($type, $record);
        // Everything happens on SwiftKudi: old /out links land on the listing page, never another website.
        return redirect()->to($listingPage, 301);
        if ($type === 'job') {
            $discovery = app(\App\Services\DiscoveryFeed::class);
            abort_unless($discovery->eligible($record, $discovery->country($request)), 403, 'Eligibility is not confirmed for this opportunity.');
        }

        $destination = $record->affiliate_url ?: $record->external_contact_url ?: $record->source_url;
        abort_unless($this->isSafeWebUrl($destination), 404);

        if (!$record->affiliate_url && !$request->user()) {
            // After signing in, bring the member back to the listing on SwiftKudi, never off-site.
            $request->session()->put('url.intended', $listingPage);
            return redirect()->route('login');
        }

        MarketplaceOutboundClick::create([
            'listing_type' => $type,
            'listing_id' => $record->getKey(),
            'user_id' => $request->user()?->getAuthIdentifier(),
            'session_hash' => $request->hasSession() ? hash('sha256', $request->session()->getId()) : null,
            'ip_hash' => $request->ip() ? hash_hmac('sha256', $request->ip(), config('app.key')) : null,
            'referrer_host' => parse_url((string) $request->headers->get('referer'), PHP_URL_HOST),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'is_affiliate' => (bool) $record->affiliate_url,
        ]);

        return redirect()->away($destination);
    }

    private function listingPage(string $type, Model $record): string
    {
        return match ($type) {
            'job' => route('jobs.show', $record),
            'service' => route('professional-services.show', $record),
            'product' => route('digital-products.show', $record),
            'growth' => route('growth.show', $record),
            'task' => route('tasks.show', $record),
            default => route('opportunities.index'),
        };
    }

    private function isSafeWebUrl(?string $url): bool
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
