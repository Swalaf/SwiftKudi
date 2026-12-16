<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Models\Job;
use App\Models\ProfessionalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lets the owner correct any listing, including adding the contact details a crawled
 * listing needs before it can appear in contact-only feeds.
 */
class ListingEditController extends Controller
{
    private const KINDS = ['job' => Job::class, 'service' => ProfessionalService::class, 'product' => DigitalProduct::class];

    private function find(string $kind, int $id)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return self::KINDS[$kind]::findOrFail($id);
    }

    public function edit(string $kind, int $id)
    {
        $listing = $this->find($kind, $id);
        $meta = $listing->source_metadata ?? [];

        return view('admin.listing-edit', compact('kind', 'listing', 'meta'));
    }

    public function update(Request $request, string $kind, int $id)
    {
        $listing = $this->find($kind, $id);
        $data = $request->validate([
            'title' => 'required|string|min:3|max:255',
            'description' => 'required|string|min:10|max:20000',
            'visible' => 'required|boolean',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:30',
            'contact_whatsapp' => 'nullable|string|max:30',
        ]);

        $meta = $listing->source_metadata ?? [];
        foreach (['contact_email', 'contact_phone', 'contact_whatsapp'] as $key) {
            if (filled($data[$key] ?? null)) {
                $meta[$key] = trim($data[$key]);
            } else {
                unset($meta[$key]);
            }
        }
        if (array_intersect_key($meta, array_flip(['contact_email', 'contact_phone', 'contact_whatsapp']))) {
            $meta['contact_policy'] = 'public_business_contact';
            $meta['contact_source'] = $meta['contact_source'] ?? 'admin';
        }

        $visible = (bool) $data['visible'];
        $changes = ['title' => $data['title'], 'description' => $data['description'], 'source_metadata' => $meta];
        $changes += $listing instanceof DigitalProduct ? ['is_active' => $visible] : ['status' => $visible ? 'active' : 'paused'];

        DB::transaction(function () use ($listing, $changes, $request, $kind) {
            $listing->forceFill($changes)->save();
            DB::table('admin_operation_events')->insert([
                'user_id' => $request->user()->id, 'action' => 'listing.edit', 'subject' => $kind . ':' . $listing->id,
                'note' => 'Edited from the admin listing editor', 'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Listing saved.');
    }
}
