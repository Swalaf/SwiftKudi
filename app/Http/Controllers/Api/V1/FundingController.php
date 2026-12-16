<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FundingCatalog;
use Illuminate\Http\Request;

/**
 * Open funding for the app: the same catalogue as /funding on the website (FundingCatalog),
 * with the "how to apply" / "how to get picked" guidance and the safety note from config/funding.php.
 * The apply link (the organiser's page) is given to signed-in members only.
 */
class FundingController extends Controller
{
    public function index(Request $request, FundingCatalog $catalog)
    {
        $audiences = config('funding.audiences');
        $types = config('funding.types');
        $for = array_key_exists((string) $request->query('for'), $audiences) ? $request->query('for') : null;
        $type = array_key_exists((string) $request->query('type'), $types) ? $request->query('type') : null;

        $where = array_key_exists((string) $request->query('where'), config('funding.where')) ? $request->query('where') : null;
        $items = $catalog->filter($for, $type, $where);
        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));

        return response()->json([
            'data' => $items->forPage($page, $perPage)->map(fn ($i) => $this->item($i))->values(),
            'meta' => [
                'current_page' => $page,
                'last_page' => max(1, (int) ceil($items->count() / $perPage)),
                'total' => $items->count(),
            ],
            'filters' => [
                'for' => collect($audiences)->map(fn ($a) => $a['label']),
                'type' => collect($types)->map(fn ($t) => $t['label']),
                'where' => collect(config('funding.where'))->map(fn ($w) => $w['label']),
            ],
            'safety' => config('funding.safety'),
        ]);
    }

    public function show(FundingCatalog $catalog, int $id)
    {
        $item = $catalog->find($id);
        abort_unless($item, 404, 'This funding is closed or no longer listed.');

        return response()->json([
            'data' => $this->item($item) + [
                'how_to_apply' => config('funding.how_to_apply.'.$item['type'], []),
                'get_picked' => config('funding.get_picked.'.$item['type'], []),
                'safety' => config('funding.safety'),
                'web_url' => route('funding.show', [$item['id'], $item['slug']]),
                // Where to apply, for signed-in members (same rule as the website's apply button).
                'apply_url' => auth('sanctum')->check() ? ($item['apply_url'] ?? null) : null,
                'apply_official' => (bool) ($item['apply_official'] ?? false),
                'apply_requires_login' => !empty($item['apply_url']) && !auth('sanctum')->check(),
            ],
        ]);
    }

    private function item(array $i): array
    {
        return [
            'id' => $i['id'],
            'title' => $i['title'],
            'summary' => $i['summary'],
            'deadline' => $i['deadline'],
            'amount' => $i['amount'],
            'fully_funded' => $i['fully_funded'],
            'type' => $i['type'],
            'type_label' => config('funding.types.'.$i['type'].'.label'),
            'audience' => $i['audience'],
            'audience_label' => config('funding.audiences.'.$i['audience'].'.label'),
            'contact_email' => $i['contact_email'],
            'region' => $i['region'] ?? null,
            'region_label' => config('funding.regions.'.($i['region'] ?? '')),
            'official_reference' => $i['reference'] ?? null,
            'published_at' => $i['published_at'],
        ];
    }
}
