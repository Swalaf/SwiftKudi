<?php

namespace App\Console\Commands;

use App\Services\FundingCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Posts open funding to SwiftKudi's own Telegram channel, one item per run, each linking to its
 * SwiftKudi page. Does nothing until TELEGRAM_BOT_TOKEN and TELEGRAM_CHANNEL are set in .env
 * (the bot must be an admin of the channel). Picks funding open to Nigerians, Africans or
 * everyone with at least a week left, and never posts the same item twice.
 */
class PostFundingToTelegram extends Command
{
    protected $signature = 'social:telegram-funding {--dry-run : Show the next post without sending}';

    protected $description = 'Post the next open funding opportunity to the SwiftKudi Telegram channel';

    private const LEDGER = 'telegram-posted.json';

    public function handle(FundingCatalog $catalog): int
    {
        $token = config('services.telegram.bot_token');
        $channel = config('services.telegram.channel');
        if ((!$token || !$channel) && !$this->option('dry-run')) {
            $this->line('Telegram is not set up (TELEGRAM_BOT_TOKEN / TELEGRAM_CHANNEL); skipping.');
            return 0;
        }

        $posted = Storage::exists(self::LEDGER) ? (array) json_decode(Storage::get(self::LEDGER), true) : [];
        $item = $catalog->all()
            ->whereIn('region', ['nigeria', 'africa', 'worldwide'])
            ->filter(fn ($f) => $f['deadline'] >= now()->addDays(7)->toDateString() && !isset($posted[$f['id']]))
            ->sortByDesc('published_at')
            ->first();
        if (!$item) {
            $this->line('Nothing new to post.');
            return 0;
        }

        $e = fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_HTML5);
        $lines = [
            '<b>'.$e($item['title']).'</b>',
            '',
            $e(Str::limit($item['summary'], 280)),
            '',
            '🗓 Deadline: '.Carbon::parse($item['deadline'])->format('j F Y'),
        ];
        if ($item['amount']) {
            $lines[] = '💰 '.$e($item['amount']);
        }
        $lines[] = '🌍 '.$e(config('funding.regions.'.$item['region'], ''));
        $lines[] = '';
        $lines[] = '👉 How to apply and get picked: '.route('funding.show', [$item['id'], $item['slug']]).'?utm_source=telegram&utm_medium=channel';
        $text = implode("\n", $lines);

        if ($this->option('dry-run')) {
            $this->line($text);
            return 0;
        }

        $response = Http::timeout(30)->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $channel, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => false,
        ]);
        if (!$response->successful() || !$response->json('ok')) {
            $this->error('Telegram refused the post: HTTP '.$response->status().' '.mb_substr((string) $response->json('description'), 0, 200));
            return 1;
        }
        $posted[$item['id']] = now()->toDateString();
        Storage::put(self::LEDGER, json_encode($posted));
        $this->info('Posted: '.$item['title']);
        return 0;
    }
}
