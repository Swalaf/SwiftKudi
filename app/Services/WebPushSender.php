<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Sends one payload to many saved browsers and returns the endpoint hashes that no longer exist. */
class WebPushSender
{
    /** @param iterable<object> $rows objects with endpoint, p256dh, auth_token, content_encoding, endpoint_hash */
    public function send(iterable $rows, array $payload): array
    {
        $public = config('services.vapid.public_key');
        $private = config('services.vapid.private_key');
        if (!$public || !$private) {
            return [];
        }

        $subject = (string) config('services.vapid.subject');
        $webPush = new WebPush(['VAPID' => ['subject' => $subject ?: 'mailto:support@swiftkudi.com', 'publicKey' => $public, 'privateKey' => $private]], ['TTL' => 86400]);
        $byEndpoint = [];
        $json = json_encode($payload);

        foreach ($rows as $row) {
            $byEndpoint[$row->endpoint] = $row->endpoint_hash;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $row->endpoint,
                'contentEncoding' => $row->content_encoding ?: 'aesgcm',
                'keys' => ['p256dh' => $row->p256dh, 'auth' => $row->auth_token],
            ]), $json);
        }

        $stale = [];
        try {
            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired() && isset($byEndpoint[$report->getEndpoint()])) {
                    $stale[] = $byEndpoint[$report->getEndpoint()];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Web push batch failed', ['error' => $e->getMessage()]);
        }

        return $stale;
    }
}
