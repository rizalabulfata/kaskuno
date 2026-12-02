<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramSetWebhookCommand extends Command
{
    protected $signature = 'telegram:set-webhook {url?}';

    protected $description = 'Set the Telegram bot webhook URL and secret token';

    public function handle(): int
    {
        $token = (string) config('services.telegram.token', '');
        $secret = (string) config('services.telegram.webhook_secret', '');

        if ($token === '' || $secret === '') {
            $this->error('TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET must be set.');

            return self::FAILURE;
        }

        $url = (string) ($this->argument('url') ?? route('webhooks.telegram'));
        $response = Http::baseUrl("https://api.telegram.org/bot{$token}")
            ->timeout(10)
            ->post('setWebhook', [
                'url' => $url,
                'secret_token' => $secret,
                'allowed_updates' => ['message', 'callback_query'],
            ]);

        if ($response->failed() || ! $response->json('ok')) {
            $this->error('Failed to set webhook: '.$response->body());

            return self::FAILURE;
        }

        $this->info("Telegram webhook set to {$url}");

        return self::SUCCESS;
    }
}
