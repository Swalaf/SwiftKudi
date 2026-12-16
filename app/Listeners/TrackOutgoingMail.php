<?php

namespace App\Listeners;

use App\Models\EmailDeliveryLog;
use App\Models\EmailSuppression;
use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Covers mail that does not go through EmailDelivery (verification, password reset,
 * framework notifications): suppressed addresses are skipped and every send is logged.
 */
class TrackOutgoingMail
{
    public function sending(MessageSending $event)
    {
        if ($this->handledByDelivery($event->message)) {
            return null;
        }

        foreach (array_keys((array) $event->message->getTo()) as $address) {
            if (EmailSuppression::isSuppressed((string) $address)) {
                Log::info('Skipped email to suppressed address', ['subject' => $event->message->getSubject()]);
                return false;
            }
        }

        return null;
    }

    public function sent(MessageSent $event): void
    {
        if ($this->handledByDelivery($event->message)) {
            return;
        }

        try {
            $logged = in_array((string) config('mail.default'), ['log', 'array'], true);
            foreach (array_keys((array) $event->message->getTo()) as $address) {
                EmailDeliveryLog::create([
                    'correlation_id' => (string) Str::uuid(),
                    'user_id' => User::where('email', $address)->value('id'),
                    'recipient_email' => mb_substr((string) $address, 0, 255),
                    'subject' => mb_substr((string) $event->message->getSubject(), 0, 255),
                    'category' => 'system',
                    'status' => $logged ? EmailDeliveryLog::STATUS_LOGGED : EmailDeliveryLog::STATUS_SENT,
                    'attempts' => 1,
                    'sent_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Could not log outgoing email', ['error' => $e->getMessage()]);
        }
    }

    protected function handledByDelivery(\Swift_Message $message): bool
    {
        return $message->getHeaders()->has(EmailDelivery::HEADER);
    }
}
