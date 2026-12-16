<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContractMilestone;
use App\Services\ContractPayouts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Where the owner settles disputed milestones: pay the freelancer or refund the client. */
class DisputeController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'open');
        $milestones = ContractMilestone::with(['contract.client', 'contract.freelancer'])
            ->when($status === 'open', fn ($q) => $q->where('status', ContractMilestone::STATUS_DISPUTED))
            ->when($status === 'settled', fn ($q) => $q->whereNotNull('disputed_at')->where('status', '!=', ContractMilestone::STATUS_DISPUTED))
            ->latest('disputed_at')->paginate(20)->withQueryString();

        return view('admin.disputes', compact('milestones', 'status'));
    }

    public function resolve(Request $request, ContractMilestone $milestone, ContractPayouts $payouts)
    {
        $data = $request->validate(['decision' => 'required|in:release,refund', 'note' => 'required|string|min:10|max:2000']);
        abort_unless($milestone->status === ContractMilestone::STATUS_DISPUTED, 422, 'This milestone is not in dispute.');
        $contract = $milestone->contract;

        if ($data['decision'] === 'release') {
            $milestone->update(['resolution_note' => 'Admin decision: ' . $data['note']]);
            $payouts->release($contract, $milestone, [ContractMilestone::STATUS_DISPUTED], 'admin');
        } else {
            $payouts->refund($contract, $milestone, 'Admin decision: ' . $data['note']);
        }

        DB::table('admin_operation_events')->insert(['user_id' => $request->user()->id, 'action' => 'dispute.' . $data['decision'],
            'subject' => 'milestone:' . $milestone->id, 'note' => $data['note'], 'created_at' => now()]);

        foreach (array_filter([$contract->client, $contract->freelancer]) as $user) {
            app(\App\Services\NotificationDispatchService::class)->sendToUser($user, 'Dispute settled',
                'SwiftKudi settled the dispute on "' . $milestone->title . '": ' . ($data['decision'] === 'release' ? 'payment released to the freelancer.' : 'payment refunded to the client.') . ' Note: ' . $data['note'],
                \App\Models\Notification::TYPE_SYSTEM, ['action_url' => route('contracts.show', $contract)]);
        }

        return back()->with('success', 'Dispute settled.');
    }
}
