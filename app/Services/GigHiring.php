<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Hiring an applicant: mark them hired, open the contract workroom and tell both sides. */
class GigHiring
{
    public function hire(JobApplication $application, ?string $employerNotes = null): Contract
    {
        $existing = Contract::where('job_application_id', $application->id)->first();
        if ($existing) {
            return $existing;
        }

        $contract = DB::transaction(function () use ($application, $employerNotes) {
            $lockedApplication = JobApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $lockedJob = Job::whereKey($lockedApplication->job_id)->lockForUpdate()->firstOrFail();

            if ($lockedJob->status !== 'active' || ($lockedJob->expires_at && $lockedJob->expires_at->isPast())) {
                throw ValidationException::withMessages(['proposal' => 'This job is no longer open for hiring.']);
            }
            if (!in_array($lockedApplication->status, ['pending', 'reviewing', 'shortlisted'], true)) {
                throw ValidationException::withMessages(['proposal' => 'This proposal has already been processed.']);
            }
            $hiredCount = JobApplication::where('job_id', $lockedJob->id)->where('status', 'hired')->count();
            if ($hiredCount >= $lockedJob->positions_available) {
                throw ValidationException::withMessages(['proposal' => 'All available positions for this job have already been filled.']);
            }

            $lockedApplication->update(['status' => 'hired', 'employer_notes' => $employerNotes, 'reviewed_at' => now()]);

            return app(ContractService::class)->createFromJobApplication($lockedApplication);
        });

        $application->refresh();
        $job = $application->job->fresh();

        if ($job->hiredApplications()->count() >= $job->positions_available) {
            JobApplication::where('job_id', $job->id)->where('status', 'pending')->update(['status' => 'rejected']);
        }

        $notify = app(NotificationManager::class);
        $notify->notify(NotificationManager::EVENT_JOB_APPLICANT_HIRED, $application->user, [
            'application_id' => $application->id, 'job_title' => $job->title, 'recipient_role' => 'freelancer', 'action_url' => route('contracts.show', $contract),
        ]);
        $notify->notify(NotificationManager::EVENT_JOB_APPLICANT_HIRED, $job->user, [
            'application_id' => $application->id, 'job_title' => $job->title, 'applicant_name' => $application->user->name ?? 'An applicant',
            'recipient_role' => 'client', 'action_url' => route('contracts.show', $contract),
        ]);
        $notify->notify(NotificationManager::EVENT_CONTRACT_STARTED, $application->user, [
            'contract_title' => $contract->title, 'action_url' => route('contracts.show', $contract),
        ]);

        return $contract;
    }
}
