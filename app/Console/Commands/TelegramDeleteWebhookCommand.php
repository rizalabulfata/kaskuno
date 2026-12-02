<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramDeleteWebhookCommand extends Command
{
    protected $signature = 'telegram:delete-webhook';

    protected $description = 'Delete the Telegram bot webhook';

    public function handle(): int
    {
        $token = (string) config('services.telegram.token', '');
        if ($token === '') {
            $this->error('TELEGRAM_BOT_TOKEN must be set.');

            return self::FAILURE;
        }

        $response = Http::baseUrl("https://api.telegram.org/bot{$token}")
            ->timeout(10)
            ->post('deleteWebhook');

        if ($response->failed() || ! $response->json('ok')) {
            $this->error('Failed to delete webhook: '.$response->body());

            return self::FAILURE;
        }

        $this->info('Telegram webhook deleted.');

        return self::SUCCESS;
    }
}
