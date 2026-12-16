<?php

namespace App\Notifications;

use App\Models\SystemSetting;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Password reset email with a clear SwiftKudi subject and text. Laravel's default subject,
 * "Reset Password Notification", looked generic and was often filed as spam.
 */
class ResetPasswordNotification extends ResetPassword
{
    protected function buildMailMessage($url)
    {
        $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return (new MailMessage)
            ->subject(trim((string) SystemSetting::get('notif_password_reset_subject')) ?: 'Reset your SwiftKudi password')
            ->greeting('Hi,')
            ->line('Someone asked to reset the password for your SwiftKudi account. Tap the button below to choose a new one.')
            ->action('Choose a new password', $url)
            ->line("This link works for {$minutes} minutes.")
            ->line("If you didn't ask for this, you can ignore this email. Your password stays the same.");
    }
}
