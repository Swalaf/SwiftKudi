<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Transactional notification email. Delivery, logging and retries are handled by
 * EmailDelivery (failures are retried by `email:retry`, not by the queue).
 */
class SendUserEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 60;

    public function __construct(
        protected User $user,
        protected string $subject,
        protected string $message,
        protected ?string $actionUrl = null,
        protected string $category = 'system'
    ) {
        $this->onQueue('notifications');
    }

    public function handle(EmailDelivery $delivery): void
    {
        if (empty($this->user->email)) {
            return;
        }

        $actionUrl = $this->actionUrl ?: url('/dashboard');
        $actionLabel = $this->actionUrl ? 'View details' : 'Open SwiftKudi';
        $data = [
            'recipient' => $this->user,
            'subjectLine' => $this->subject,
            'messageText' => $this->message,
            'actionUrl' => $actionUrl,
            'actionLabel' => $actionLabel,
            'preferencesUrl' => $delivery->preferencesUrl($this->user),
        ];

        $delivery->send($this->user, $this->user->email, $this->subject, view('emails.marketplace-notification', $data)->render(), [
            'category' => $this->category,
            'text' => view('emails.marketplace-notification-text', $data)->render(),
        ]);
    }
}
