<?php

namespace App\Http\Controllers;

use App\Services\FundingCatalog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Open funding worldwide for startups, NGOs and individuals, with how to apply and how to get picked. */
class FundingController extends Controller
{
    /** Scholarships on their own page: the funding list, fixed to scholarships. */
    public function scholarships(Request $request, FundingCatalog $catalog)
    {
        $where = array_key_exists((string) $request->query('where'), config('funding.where')) ? $request->query('where') : null;
        $items = $catalog->filter(null, 'scholarship', $where);
        $page = max(1, (int) $request->query('page', 1));

        return view('funding.scholarships', [
            'funding' => new LengthAwarePaginator($items->forPage($page, 20)->values(), $items->count(), 20, $page, [
                'path' => $request->url(), 'query' => $request->query(),
            ]),
            'where' => $where,
            'total' => $catalog->filter(null, 'scholarship')->count(),
        ]);
    }

    public function index(Request $request, FundingCatalog $catalog)
    {
        $for = array_key_exists($request->query('for'), config('funding.audiences')) ? $request->query('for') : null;
        $type = array_key_exists($request->query('type'), config('funding.types')) ? $request->query('type') : null;
        $where = array_key_exists((string) $request->query('where'), config('funding.where')) ? $request->query('where') : null;
        $items = $catalog->filter($for, $type, $where);

        $page = max(1, (int) $request->query('page', 1));
        $funding = new LengthAwarePaginator($items->forPage($page, 20)->values(), $items->count(), 20, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('funding.index', [
            'funding' => $funding,
            'for' => $for,
            'type' => $type,
            'where' => $where,
            'total' => $catalog->all()->count(),
        ]);
    }

    public function show(FundingCatalog $catalog, int $id, ?string $slug = null)
    {
        $item = $catalog->find($id);
        if (!$item) {
            return response()->view('funding.closed', [], 404);
        }
        if ($slug !== $item['slug']) {
            return redirect()->route('funding.show', [$item['id'], $item['slug']], 301);
        }

        $related = $catalog->all()
            ->where('id', '!=', $item['id'])
            ->filter(fn ($other) => $other['audience'] === $item['audience'] || $other['type'] === $item['type'])
            ->take(4);

        return view('funding.show', [
            'item' => $item,
            'apply' => config('funding.how_to_apply.'.$item['type']),
            'picked' => config('funding.get_picked.'.$item['type']),
            'related' => $related,
        ]);
    }
}
