<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobBookmark;
use App\Models\SavedListing;
use Illuminate\Http\Request;

/** One saved list for jobs, tasks, services and collected opportunities. */
class SavedController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $jobs = JobBookmark::with('job')->where('user_id', $user->id)->latest()->get()
            ->filter(fn ($b) => $b->job)
            ->map(fn ($b) => [
                'type' => 'job', 'id' => $b->job_id, 'title' => $b->job->title,
                'url' => route('jobs.show', $b->job), 'external' => false,
                'status' => $this->jobStatus($b->job), 'saved_at' => $b->created_at,
            ]);

        $others = SavedListing::where('user_id', $user->id)->latest()->get()
            ->map(function (SavedListing $saved) {
                $listing = $saved->listing();
                if (!$listing) {
                    return null;
                }

                return match ($saved->listing_type) {
                    'task' => ['type' => 'task', 'id' => $listing->id, 'title' => $listing->title, 'url' => route('tasks.show', $listing), 'external' => false,
                        'status' => $listing->is_active && $listing->completed_slots < $listing->total_slots ? 'Open' : 'No longer available', 'saved_at' => $saved->created_at],
                    'service' => ['type' => 'service', 'id' => $listing->id, 'title' => $listing->title, 'url' => route('professional-services.show', $listing), 'external' => false,
                        'status' => $listing->status === 'active' ? 'Available' : 'No longer available', 'saved_at' => $saved->created_at],
                    'opportunity' => ['type' => 'opportunity', 'id' => $listing->id, 'title' => $listing->title, 'url' => $listing->source_url, 'external' => true,
                        'status' => $listing->deadline ? ($listing->deadline->isPast() ? 'Deadline passed' : 'Deadline ' . $listing->deadline->format('j M Y')) : 'Open', 'saved_at' => $saved->created_at],
                    default => null,
                };
            })
            ->filter();

        return view('saved.index', ['items' => $jobs->concat($others)->sortByDesc('saved_at')->values()]);
    }

    public function toggle(Request $request, string $type, int $id)
    {
        abort_unless($type === 'job' || array_key_exists($type, SavedListing::TYPES), 404);
        $user = $request->user();

        if ($type === 'job') {
            Job::findOrFail($id);
            $existing = JobBookmark::where('user_id', $user->id)->where('job_id', $id);
            $saved = !$existing->exists();
            $saved ? JobBookmark::firstOrCreate(['user_id' => $user->id, 'job_id' => $id]) : $existing->delete();
        } else {
            SavedListing::TYPES[$type]::findOrFail($id);
            $existing = SavedListing::where(['user_id' => $user->id, 'listing_type' => $type, 'listing_id' => $id]);
            $saved = !$existing->exists();
            $saved ? SavedListing::firstOrCreate(['user_id' => $user->id, 'listing_type' => $type, 'listing_id' => $id]) : $existing->delete();
        }

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back()->with('success', $saved ? 'Saved. Find it any time under Saved.' : 'Removed from Saved.');
    }

    protected function jobStatus(Job $job): string
    {
        if ($job->status !== 'active' || ($job->expires_at && $job->expires_at->isPast())) {
            return 'No longer accepting applications';
        }

        return $job->expires_at ? 'Closes ' . $job->expires_at->diffForHumans() : 'Open';
    }
}
