<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Investor;
use Illuminate\Http\Request;

/** The investor directory for the app (same data as /investors on the website). */
class InvestorController extends Controller
{
    public function index(Request $request)
    {
        $type = array_key_exists((string) $request->query('type'), Investor::TYPES) ? $request->query('type') : null;
        $country = preg_match('/^[A-Z]{2}$/', (string) $request->query('country')) ? $request->query('country') : null;
        $q = trim(mb_substr((string) $request->query('q'), 0, 80));

        $page = Investor::listed()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($country, fn ($query) => $query->where('country_code', $country))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderByRaw("CASE WHEN country_code = 'NG' THEN 0 ELSE 1 END")->orderBy('name')
            ->paginate(30);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($i) => $this->item($i))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'filters' => ['type' => Investor::TYPES],
            'attribution' => 'Investor data from Wikidata (CC0).',
        ]);
    }

    public function show(int $id)
    {
        return response()->json(['data' => $this->item(Investor::listed()->findOrFail($id))]);
    }

    private function item(Investor $i): array
    {
        return [
            'id' => $i->id,
            'name' => $i->name,
            'type' => $i->type,
            'type_label' => $i->type_label,
            'description' => $i->description,
            'country' => $i->country,
            'country_code' => $i->country_code,
            'city' => $i->city,
            'website' => $i->website,
            'linkedin' => $i->linkedin ? 'https://www.linkedin.com/company/'.$i->linkedin : null,
            'x' => $i->x_handle ? 'https://x.com/'.$i->x_handle : null,
            'founded' => $i->founded,
            'web_url' => route('investors.show', [$i->id, $i->slug]),
        ];
    }
}
