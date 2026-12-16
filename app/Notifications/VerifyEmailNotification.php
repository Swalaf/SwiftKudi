<?php

namespace App\Notifications;

use App\Models\SystemSetting;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    private ?string $firstName = null;

    public function toMail($notifiable)
    {
        $this->firstName = trim(strtok((string) ($notifiable->name ?? ''), ' ')) ?: null;

        return parent::toMail($notifiable);
    }

    protected function buildMailMessage($url)
    {
        // Saved-but-blank settings used to send this with no subject (Laravel then used the class
        // name, "Verify Email Notification") and no text: a bare email that Gmail sent to spam.
        $subject = trim((string) SystemSetting::get('notif_email_verify_subject')) ?: 'Confirm your SwiftKudi email';
        $bodyTemplate = trim((string) SystemSetting::get('notif_email_verify_body')) ?: "Thanks for joining {{site_name}}, where you can find paid jobs and gigs and hire trusted help near you.\n\nTap the button below to confirm this is your email address. It takes one second.\n\n{{verify_link}}";

        $replacements = [
            '{{site_name}}' => config('app.name', 'SwiftKudi'),
            '{{user_name}}' => $this->firstName ?? 'there',
            '{{verify_link}}' => $url,
        ];

        $bodyText = str_replace(array_keys($replacements), array_values($replacements), (string) $bodyTemplate);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $bodyText))));

        $mail = (new MailMessage)->subject($subject)->greeting('Hi ' . ($this->firstName ?? 'there') . ',');

        foreach ($lines as $line) {
            if (strpos($line, $url) !== false) {
                continue;
            }

            $mail->line($line);
        }

        $mail->action('Confirm my email', $url)
            ->line('If you did not sign up for SwiftKudi, you can ignore this email.');

        return $mail;
    }
}
