<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\Request;

/** Admin: add, pause and remove affiliate links and sponsored cards. */
class PromotionsController extends Controller
{
    public function index()
    {
        return view('admin.promotions', ['promotions' => Promotion::latest()->paginate(30)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:' . implode(',', array_keys(Promotion::KINDS)),
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:300',
            'url' => ['required', 'url', 'max:2000', 'regex:/^https:\/\//i'],
            'sponsor_name' => 'nullable|string|max:120',
            'placement' => 'required|in:' . implode(',', array_keys(Promotion::PLACEMENTS)),
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ], ['url.regex' => 'Use a secure https:// link.']);
        Promotion::create($data + ['is_active' => true]);

        return back()->with('success', 'Promotion added. It shows straight away in its slot.');
    }

    public function toggle(Promotion $promotion)
    {
        $promotion->update(['is_active' => !$promotion->is_active]);

        return back()->with('success', $promotion->is_active ? 'Promotion is live again.' : 'Promotion paused.');
    }

    public function destroy(Promotion $promotion)
    {
        $promotion->delete();

        return back()->with('success', 'Promotion removed.');
    }
}
