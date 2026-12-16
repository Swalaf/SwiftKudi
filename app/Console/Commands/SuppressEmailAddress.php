<?php

namespace App\Console\Commands;

use App\Models\EmailSuppression;
use Illuminate\Console\Command;

class SuppressEmailAddress extends Command
{
    protected $signature = 'email:suppress
                            {email : Address to stop emailing}
                            {--reason=manual : bounce, complaint or manual}
                            {--remove : Allow email to this address again}';

    protected $description = 'Add or remove an address on the email suppression list (e.g. from provider bounce/complaint reports)';

    public function handle(): int
    {
        $email = EmailSuppression::normalize($this->argument('email'));

        if ($this->option('remove')) {
            EmailSuppression::where('email', $email)->delete();
            $this->info("$email can receive email again.");
            return self::SUCCESS;
        }

        $reason = $this->option('reason');
        if (!in_array($reason, [EmailSuppression::REASON_BOUNCE, EmailSuppression::REASON_COMPLAINT, EmailSuppression::REASON_MANUAL], true)) {
            $this->error('Reason must be bounce, complaint or manual.');
            return self::INVALID;
        }

        EmailSuppression::suppress($email, $reason, 'Added from the command line');
        $this->info("$email is suppressed ($reason).");

        return self::SUCCESS;
    }
}
