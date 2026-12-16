<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceConversation;
use App\Models\ServiceProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Member profiles, the support inbox and recent errors: things the owner checks often. */
class AdminInsightsController extends Controller
{
    public function profiles(Request $request)
    {
        $kind = $request->query('kind');
        $profiles = ServiceProviderProfile::with('user')
            ->whereHas('user')
            ->when(in_array($kind, ['professional', 'artisan'], true), fn ($q) => $q->where('provider_kind', $kind))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('professional_title', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->orderByRaw('hidden_at IS NULL')->orderByDesc('profile_views')->orderByDesc('updated_at')
            ->paginate(30)->withQueryString();

        return view('admin.profiles', compact('profiles', 'kind'));
    }

    public function toggleProfile(Request $request, ServiceProviderProfile $profile)
    {
        $hide = !$profile->hidden_at;
        $profile->forceFill(['hidden_at' => $hide ? now() : null])->save();
        DB::table('admin_operation_events')->insert(['user_id' => $request->user()->id, 'action' => $hide ? 'profile.hide' : 'profile.show',
            'subject' => 'user:' . $profile->user_id, 'note' => $request->input('reason') ?: ($hide ? 'Hidden from listings' : 'Shown again'), 'created_at' => now()]);

        return back()->with('success', $hide ? 'Profile hidden. It no longer appears in listings or search.' : 'Profile visible again.');
    }

    public function support()
    {
        $adminId = auth()->id();
        $threads = MarketplaceConversation::with(['buyer', 'latestMessage'])
            ->where('type', 'support')
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('is_read', false)->where('sender_id', '!=', $adminId)])
            ->orderByDesc('last_message_at')->orderByDesc('updated_at')
            ->paginate(30);

        return view('admin.support-inbox', compact('threads'));
    }

    /** The last errors from the application log, newest first. Messages only, no stack traces. */
    public function errors()
    {
        // Daily logs are laravel-YYYY-MM-DD.log; read today's and yesterday's (and the old single file if present).
        $files = collect(glob(storage_path('logs/laravel*.log')) ?: [])->sortByDesc(fn ($f) => filemtime($f))->take(2)->reverse();
        $lines = [];
        foreach ($files as $path) {
            if (!is_readable($path)) {
                continue;
            }
            $handle = fopen($path, 'r');
            fseek($handle, max(0, filesize($path) - 2_000_000)); // the last ~2 MB is plenty
            while (($line = fgets($handle)) !== false) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $m)) {
                    $lines[] = ['at' => $m[1], 'level' => $m[2], 'message' => mb_strimwidth(preg_replace('/\s*\{"(userId|exception)".*$/', '', $m[3]), 0, 400, '…')];
                }
            }
            fclose($handle);
        }
        $errors = collect($lines)->reverse()->values();
        $grouped = $errors->groupBy(fn ($e) => mb_substr(preg_replace('/\d+/', '#', $e['message']), 0, 120))
            ->map(fn ($group) => ['count' => $group->count(), 'last' => $group->first()])->sortByDesc(fn ($g) => $g['last']['at'])->take(50);

        return view('admin.errors', ['grouped' => $grouped, 'total' => $errors->count()]);
    }
}
