<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use Illuminate\Http\Request;

/** Worldwide investor directory: VC and PE firms, accelerators, incubators and development banks. */
class InvestorController extends Controller
{
    /** Venture capital firms on their own page. */
    public function vc(Request $request)
    {
        return $this->index($request, 'vc');
    }

    public function index(Request $request, ?string $only = null)
    {
        $only = is_string($only) ? $only : null;
        $type = $only ?: (array_key_exists((string) $request->query('type'), Investor::TYPES) ? $request->query('type') : null);
        $country = preg_match('/^[A-Z]{2}$/', (string) $request->query('country')) ? $request->query('country') : null;
        $q = trim(mb_substr((string) $request->query('q'), 0, 80));

        $investors = Investor::listed()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($country, fn ($query) => $query->where('country_code', $country))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('description', 'like', '%'.$q.'%')->orWhere('city', 'like', '%'.$q.'%')))
            ->orderByRaw("CASE WHEN country_code IN ('NG') THEN 0 WHEN country_code IN ('GH','KE','ZA','EG','RW','SN','CI','MA','TN','UG','TZ','ET') OR source = 'curated' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(30)->withQueryString();

        $countries = Investor::listed()->when($only, fn ($query) => $query->where('type', $only))->whereNotNull('country_code')
            ->selectRaw('country_code, MAX(country) as country, COUNT(*) as n')->groupBy('country_code')
            ->orderBy('country')->get();

        return view('investors.index', [
            'investors' => $investors,
            'countries' => $countries,
            'type' => $type,
            'country' => $country,
            'q' => $q,
            'total' => Investor::listed()->when($only, fn ($query) => $query->where('type', $only))->count(),
            'only' => $only,
        ]);
    }

    public function show(int $id, ?string $slug = null)
    {
        $investor = Investor::listed()->findOrFail($id);
        if ($slug !== $investor->slug) {
            return redirect()->route('investors.show', [$investor->id, $investor->slug], 301);
        }
        $similar = Investor::listed()->where('id', '!=', $investor->id)->where('type', $investor->type)
            ->when($investor->country_code, fn ($q) => $q->where('country_code', $investor->country_code))
            ->inRandomOrder()->limit(6)->get();

        return view('investors.show', ['investor' => $investor, 'similar' => $similar]);
    }
}
