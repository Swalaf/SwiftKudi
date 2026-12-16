<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RunsWebActions;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ProfessionalServiceController;
use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Provider profiles: the public profile clients see (same visibility as /freelancers/{slug})
 * and the member's own profile editor (same validation and saving as /services/profile).
 */
class ProfileController extends Controller
{
    use RunsWebActions;

    public static function present(ServiceProviderProfile $p, bool $private = false): array
    {
        $u = $p->user;
        $loc = ['city' => $p->city, 'region' => $p->region, 'works_remotely' => (bool) $p->works_remotely];

        return [
            'user_id' => $p->user_id,
            'slug' => $p->slug,
            'name' => $u?->name,
            'photo' => $u?->photoUrl(),
            'kind' => $p->provider_kind,
            'title' => $p->professional_title,
            'bio' => $p->bio,
            'skills' => array_values(array_filter((array) $p->skills)),
            'languages' => array_values(array_filter((array) $p->languages)),
            'experience_level' => $p->experience_level,
            'years_experience' => $p->years_experience,
            'rate_min' => $p->rate_min !== null ? (float) $p->rate_min : null,
            'rate_max' => $p->rate_max !== null ? (float) $p->rate_max : null,
            'rate_unit' => $p->rate_unit,
            'is_available' => (bool) $p->is_available,
            'availability_note' => $p->availability_note,
            'average_rating' => $p->average_rating !== null ? (float) $p->average_rating : null,
            'total_reviews' => (int) $p->total_reviews,
            'orders_completed' => (int) $p->total_orders_completed,
            'portfolio_links' => array_values(array_filter((array) $p->portfolio_links)),
            'verified' => (bool) ($u && method_exists($u, 'isVerified') && $u->isVerified()),
            'member_since' => $u?->created_at?->toIso8601String(),
        ] + $loc + ($private ? [
            'whatsapp' => $p->whatsapp,
            'public_email' => $p->public_email,
            'is_public' => $p->isPublic(),
            'missing' => $p->missingForPublic(),
        ] : []);
    }

    /** Public profile + the provider's active services. 404 unless the profile is public (owner sees their own). */
    public function show(Request $request, int $userId)
    {
        $p = ServiceProviderProfile::with('user')->where('user_id', $userId)->firstOrFail();
        abort_unless($p->isPublic() || $request->user('sanctum')?->id === $userId, 404);

        $services = ProfessionalService::where('user_id', $userId)->where('status', ProfessionalService::STATUS_ACTIVE)->latest()->limit(12)->get();

        return response()->json(['data' => self::present($p) + [
            'services' => $services->map(fn ($s) => ServiceController::card($s))->values(),
        ]]);
    }

    public function mine(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $p = ServiceProviderProfile::with('user')->firstOrNew(['user_id' => $user->id], ['provider_kind' => $user->provider_kind ?: 'professional', 'is_available' => true]);
        $p->setRelation('user', $user);

        return response()->json([
            'data' => self::present($p, true),
            'options' => [
                'levels' => ServiceProviderProfile::LEVELS,
                'years' => ServiceProviderProfile::YEARS,
                'rate_units' => ServiceProviderProfile::RATE_UNITS,
                'states' => array_values(config('nigeria-states')),
            ],
        ]);
    }

    /** Same fields as the website's profile form; `photo` may be sent as multipart. */
    public function update(Request $request)
    {
        abort_unless($request->user()->hasFeatureAccess('professional_services'), 403, 'Offering services is not open for your account yet.');
        foreach (['skills', 'languages', 'portfolio_links'] as $list) {
            if (is_array($request->input($list))) {
                $request->merge([$list => json_encode(array_values($request->input($list)))]);
            }
        }
        $this->asWebMember($request);
        $res = app(ProfessionalServiceController::class)->updateProfile($request);
        if ($res->getStatusCode() >= 400) {
            return $res;
        }

        return $this->mine($request);
    }
}
