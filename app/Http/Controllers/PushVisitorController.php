<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\PushVisitor;
use App\Support\PushEndpoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Alerts for people who are not signed in. Members use PushSubscriptionController. */
class PushVisitorController extends Controller
{
    public function join(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => 'required|string|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|string|max:20',
        ]);
        abort_unless(PushEndpoint::allowed($data['endpoint']), 422, 'Unsupported push service.');

        $hash = hash('sha256', $data['endpoint']);
        // A signed-in member already has this browser saved: do not send it twice.
        if (!PushSubscription::where('endpoint_hash', $hash)->exists()) {
            PushVisitor::updateOrCreate(['endpoint_hash' => $hash], [
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aesgcm',
            ]);
        }

        return response()->json(['status' => 'subscribed']);
    }

    public function leave(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => 'required|string|max:2000']);
        PushVisitor::where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['status' => 'unsubscribed']);
    }
}
