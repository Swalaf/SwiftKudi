<?php

namespace App\Services;

use App\Models\EmailDeliveryLog;
use App\Models\EmailSuppression;
use App\Models\NotificationPreference;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The single path for SwiftKudi email: every message is checked against suppressions and
 * preferences, deduplicated, logged in email_delivery_logs with an honest status, and retried
 * with back-off when the provider fails temporarily.
 */
class EmailDelivery
{
    public const HEADER = 'X-SwiftKudi-Delivery';

    // Results that did not create a delivery attempt.
    public const SKIP_SUPPRESSED = 'suppressed';
    public const SKIP_PREFERENCE = 'preference';
    public const SKIP_CAPPED = 'capped';
    public const SKIP_DUPLICATE = 'duplicate';
    public const SKIP_UNVERIFIED = 'unverified';
    public const SKIP_NO_PROVIDER = 'no_provider';
    public const SKIP_PAUSED = 'provider_limit';

    /** Set when the provider reports a sending limit; the rest of the run is skipped. */
    protected static bool $providerPaused = false;

    /**
     * Send one email.
     *
     * Options:
     *  - category: notification preference category (jobs, marketing, system, payments, ...)
     *  - campaign: engagement campaign name; optional campaigns count towards frequency caps
     *  - optional: true for anything that is not a direct response to the member's own activity
     *  - dedupe_key: a message with the same key is only ever delivered once
     *  - text: plain-text alternative
     *  - unsubscribe_category: category switched off by the one-click unsubscribe header
     *
     * @return string an EmailDeliveryLog status, or one of the SKIP_* reasons
     */
    public function send(?User $user, string $email, string $subject, string $html, array $options = []): string
    {
        $email = trim($email);
        $category = $options['category'] ?? 'system';
        $optional = (bool) ($options['optional'] ?? false);
        $dedupeKey = $options['dedupe_key'] ?? null;

        if ($reason = $this->blockedReason($user, $email, $options)) {
            return $reason;
        }

        $headers = [];
        if ($user && ($unsubscribe = $options['unsubscribe_category'] ?? ($optional ? $category : null))) {
            $headers['List-Unsubscribe'] = '<' . $this->unsubscribeUrl($user, $unsubscribe) . '>';
            $headers['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        }

        try {
            $log = EmailDeliveryLog::create([
                'correlation_id' => (string) Str::uuid(),
                'user_id' => $user?->id,
                'recipient_email' => mb_substr($email, 0, 255),
                'subject' => mb_substr($subject, 0, 255),
                'category' => $category,
                'campaign' => $options['campaign'] ?? null,
                'is_optional' => $optional,
                'dedupe_key' => $dedupeKey,
                'status' => EmailDeliveryLog::STATUS_SENDING,
                'attempts' => 0,
                'payload' => ['html' => $html, 'text' => $options['text'] ?? null, 'headers' => $headers],
            ]);
        } catch (QueryException $e) {
            // Another run claimed the same dedupe key first.
            if ($dedupeKey && EmailDeliveryLog::where('dedupe_key', $dedupeKey)->exists()) {
                return self::SKIP_DUPLICATE;
            }
            throw $e;
        }

        return $this->attempt($log);
    }

    /** Why this message would not be sent right now, or null when it would. Used for dry runs too. */
    public function blockedReason(?User $user, string $email, array $options = []): ?string
    {
        $email = trim($email);
        if ($email === '' || EmailSuppression::isSuppressed($email)) {
            return self::SKIP_SUPPRESSED;
        }

        if (!empty($options['optional']) && ($reason = $this->optionalBlocked($user, $options['category'] ?? 'system'))) {
            return $reason;
        }

        if (!empty($options['dedupe_key']) && EmailDeliveryLog::where('dedupe_key', $options['dedupe_key'])->exists()) {
            return self::SKIP_DUPLICATE;
        }

        if (!$this->providerAvailable()) {
            return self::SKIP_NO_PROVIDER;
        }

        return self::$providerPaused ? self::SKIP_PAUSED : null;
    }

    /** Deliver (or re-deliver) a logged message and record the outcome. */
    public function attempt(EmailDeliveryLog $log): string
    {
        $payload = $log->payload ?? [];
        $log->attempts++;

        try {
            Mail::send([], [], function (Message $message) use ($log, $payload) {
                $message->to($log->recipient_email)->subject($log->subject);
                $message->setBody($payload['html'] ?? '', 'text/html');
                if (!empty($payload['text'])) {
                    $message->addPart($payload['text'], 'text/plain');
                }
                $headers = $message->getSwiftMessage()->getHeaders();
                $headers->addTextHeader(self::HEADER, (string) $log->id);
                foreach ($payload['headers'] ?? [] as $name => $value) {
                    $headers->addTextHeader($name, $value);
                }
            });

            $log->forceFill([
                'status' => $this->mailerDelivers() ? EmailDeliveryLog::STATUS_SENT : EmailDeliveryLog::STATUS_LOGGED,
                'sent_at' => now(),
                'last_error' => null,
                'next_attempt_at' => null,
            ])->save();
        } catch (\Throwable $e) {
            $this->recordFailure($log, $e);
        }

        return $log->status;
    }

    /** Retry messages whose back-off has elapsed. */
    public function retryDue(int $limit = 100): int
    {
        $count = 0;
        EmailDeliveryLog::where('status', EmailDeliveryLog::STATUS_RETRYING)
            ->where('next_attempt_at', '<=', now())
            ->orderBy('next_attempt_at')
            ->limit($limit)
            ->get()
            ->each(function (EmailDeliveryLog $log) use (&$count) {
                if (EmailSuppression::isSuppressed($log->recipient_email)) {
                    $log->forceFill(['status' => EmailDeliveryLog::STATUS_FAILED, 'last_error' => 'Address suppressed', 'next_attempt_at' => null])->save();
                    return;
                }
                if (!self::$providerPaused) {
                    $this->attempt($log);
                    $count++;
                }
            });

        return $count;
    }

    public function unsubscribeUrl(User $user, string $category): string
    {
        return route('email.unsubscribe', ['token' => NotificationPreference::forUser($user)->emailToken(), 'category' => $category]);
    }

    public function preferencesUrl(User $user): string
    {
        return route('email.preferences', ['token' => NotificationPreference::forUser($user)->emailToken()]);
    }

    /** Optional emails respect preferences, verification and frequency caps. */
    protected function optionalBlocked(?User $user, string $category): ?string
    {
        if (!$user) {
            return self::SKIP_PREFERENCE;
        }

        if (config('email-engagement.require_verified') && !$user->email_verified_at) {
            return self::SKIP_UNVERIFIED;
        }

        if (!NotificationPreference::forUser($user)->channelEnabled($category, NotificationPreference::CHANNEL_EMAIL)) {
            return self::SKIP_PREFERENCE;
        }

        $recent = fn ($since) => EmailDeliveryLog::where('user_id', $user->id)
            ->where('is_optional', true)
            ->whereIn('status', [EmailDeliveryLog::STATUS_SENT, EmailDeliveryLog::STATUS_LOGGED, EmailDeliveryLog::STATUS_SENDING, EmailDeliveryLog::STATUS_RETRYING])
            ->where('created_at', '>=', $since)
            ->count();

        if ($recent(now()->subDay()) >= config('email-engagement.max_per_day', 1)
            || $recent(now()->subWeek()) >= config('email-engagement.max_per_week', 3)) {
            return self::SKIP_CAPPED;
        }

        return null;
    }

    public function providerAvailable(): bool
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            return true;
        }

        if ($mailer === 'smtp') {
            $host = (string) config('mail.mailers.smtp.host');
            if ($host === '' || (app()->environment('production') && in_array($host, ['localhost', '127.0.0.1', 'mailhog', 'mailpit'], true))) {
                return false;
            }
            // When the admin SMTP switch exists, it decides.
            return SystemSetting::get('smtp_enabled') === null || SystemSetting::getBool('smtp_enabled', true);
        }

        return $mailer !== '';
    }

    protected function mailerDelivers(): bool
    {
        return !in_array((string) config('mail.default'), ['log', 'array'], true);
    }

    protected function recordFailure(EmailDeliveryLog $log, \Throwable $e): void
    {
        $error = mb_substr($e->getMessage(), 0, 1000);
        $permanent = (bool) preg_match('/\b(550|551|553|554)\b.*(user|mailbox|recipient|address|unknown|exist|invalid|rejected)/i', $error);
        $limited = (bool) preg_match('/\b(421|451|452|566)\b.*(limit|quota|too many|rate)|limit exceeded/i', $error);
        $backoff = config('email-engagement.backoff_minutes', [15, 60, 240]);

        if ($limited) {
            // Stop this run; the remaining messages wait for the next scheduled retry.
            self::$providerPaused = true;
        }

        if ($permanent) {
            EmailSuppression::suppress($log->recipient_email, EmailSuppression::REASON_BOUNCE, $error);
            $status = EmailDeliveryLog::STATUS_FAILED;
            $next = null;
        } elseif ($log->attempts >= config('email-engagement.max_attempts', 4)) {
            $status = EmailDeliveryLog::STATUS_FAILED;
            $next = null;
        } else {
            $status = EmailDeliveryLog::STATUS_RETRYING;
            $next = now()->addMinutes((int) ($backoff[$log->attempts - 1] ?? end($backoff)));
        }

        $log->forceFill(['status' => $status, 'last_error' => $error, 'next_attempt_at' => $next])->save();

        Log::warning('Email delivery failed', [
            'log_id' => $log->id,
            'attempts' => $log->attempts,
            'status' => $status,
            'error' => $error,
        ]);
    }

    /** For tests and long-running workers. */
    public static function resetProviderPause(): void
    {
        self::$providerPaused = false;
    }
}
