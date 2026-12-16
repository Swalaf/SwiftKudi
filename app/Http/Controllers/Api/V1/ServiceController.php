<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use App\Services\DiscoveryFeed;
use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;

/** Hire tab: artisans and professionals, searchable by trade/keyword and Nigerian state. */
class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate([
            'kind' => ['nullable', 'in:artisan,professional'],
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:190'],
            'state' => ['nullable', 'string', 'in:' . implode(',', config('nigeria-states'))],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $state = isset($v['state']) ? str_replace('FCT ', '', $v['state']) : null;

        $page = ProfessionalService::active()->with(['category', 'seller'])
            ->when($v['kind'] ?? null, fn ($q, $k) => $q->where('provider_kind', $k))
            ->when($v['category'] ?? null, fn ($q, $c) => $q->ofCategory($c))
            ->when($v['search'] ?? null, fn ($q, $s) => $q->search(trim($s)))
            ->when($state, fn ($q) => $q->where(fn ($w) => $w->where('region', 'like', "%$state%")->orWhere('city', 'like', "%$state%")))
            ->latest()->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($s) => self::card($s)),
            'meta' => ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()],
        ]);
    }

    public static function card(ProfessionalService $s): array
    {
        return [
            'id' => $s->id,
            'slug' => $s->slug,
            'title' => $s->title,
            'kind' => $s->provider_kind,
            'excerpt' => \Illuminate\Support\Str::limit(strip_tags((string) $s->description), 160),
            'category' => $s->category?->name,
            'price' => $s->price !== null ? (float) $s->price : null,
            'delivery_days' => $s->delivery_days,
            'city' => $s->city,
            'region' => $s->region,
            'is_external' => (bool) $s->is_external,
            'provider' => $s->is_external
                ? ['id' => null, 'name' => $s->external_provider_name ?: $s->source_name, 'avatar' => null]
                : ($s->seller ? ['id' => $s->seller->id, 'name' => $s->seller->name, 'avatar' => $s->seller->photoUrl()] : null),
        ];
    }

    /** Service detail like /services/{service}: description, reviews, and how to reach the provider. */
    public function show(Request $request, $service)
    {
        $s = ctype_digit((string) $service) ? ProfessionalService::findOrFail((int) $service) : ProfessionalService::where('slug', $service)->firstOrFail();
        $user = $request->user('sanctum');
        abort_if($s->status !== ProfessionalService::STATUS_ACTIVE && $user?->id !== $s->user_id, 404);
        $s->load(['category', 'seller']);
        $profile = $s->is_external ? null : ServiceProviderProfile::with('user')->where('user_id', $s->user_id)->first();

        return response()->json(['data' => self::card($s) + [
            'description' => $s->description,
            'revisions_included' => $s->revisions_included,
            'photos' => collect($s->is_external ? [] : (array) $s->portfolio_images)->map(fn ($p) => \App\Support\PublicMedia::url($p, 'service'))->filter()->values(),
            'reviews' => $s->reviews()->with('reviewer')->latest()->limit(8)->get()->map(fn ($r) => [
                'rating' => (int) $r->rating, 'comment' => $r->comment, 'name' => $r->reviewer?->name, 'created_at' => $r->created_at?->toIso8601String(),
            ]),
            // SwiftKudi providers are messaged in-app; shared listings reveal a business contact (Pass rule).
            'contact' => $s->is_external ? 'details' : 'chat',
            'has_contact' => $s->is_external ? (bool) app(\App\Services\OpportunityContact::class)->details($s) : true,
            'provider_profile' => $profile && ($profile->isPublic() || $user?->id === $s->user_id) ? ProfileController::present($profile) : null,
            'is_mine' => $user?->id === $s->user_id,
        ]]);
    }

    /** Shared (imported) listing contact, like /contact/service/{id}: one free reach a month, then 402. */
    public function contact(Request $request, ProfessionalService $service, SwiftKudiPass $pass, DiscoveryFeed $discovery)
    {
        abort_unless($service->is_external && $discovery->eligible($service, null), 404);
        $details = app(\App\Services\OpportunityContact::class)->details($service);
        abort_unless($details, 404);
        $user = $request->user();
        if (!$pass->mayReach($user, 'service', $service->id)) {
            return response()->json(['message' => "You've used your free new conversation for this month.", 'pass_required' => true, 'for' => SwiftKudiPass::reachAction('service')], 402);
        }
        $pass->recordReach($user, 'service', $service->id);

        return response()->json(['data' => $details]);
    }
}
