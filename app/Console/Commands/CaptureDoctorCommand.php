<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CaptureDoctorCommand extends Command
{
    protected $signature = 'capture:doctor';

    protected $description = 'Verify Chat Capture & OCR configuration and channel connectivity';

    public function handle(): int
    {
        $healthy = true;

        if (! (bool) config('capture.enabled')) {
            $this->warn('CAPTURE_ENABLED is false.');

            return self::FAILURE;
        }

        $tgToken = (string) config('services.telegram.token', '');
        $tgSecret = (string) config('services.telegram.webhook_secret', '');

        if ($tgToken === '' || $tgSecret === '') {
            $this->error('Telegram config missing: TELEGRAM_BOT_TOKEN or TELEGRAM_WEBHOOK_SECRET.');
            $healthy = false;
        } else {
            $res = Http::baseUrl("https://api.telegram.org/bot{$tgToken}")
                ->timeout(8)
                ->get('getWebhookInfo');
            if ($res->successful() && $res->json('ok')) {
                $this->info('Telegram getWebhookInfo: OK ('.(string) $res->json('result.url', 'unset').')');
            } else {
                $this->error('Telegram getWebhookInfo failed: '.$res->status());
                $healthy = false;
            }
        }

        $waToken = (string) config('services.whatsapp.access_token', '');
        $waPhoneId = (string) config('services.whatsapp.phone_number_id', '');
        $waSecret = (string) config('services.whatsapp.app_secret', '');

        if ($waToken !== '' || $waPhoneId !== '') {
            if ($waToken === '' || $waPhoneId === '' || $waSecret === '') {
                $this->error('WhatsApp config incomplete (token, phone_number_id, app_secret required).');
                $healthy = false;
            } else {
                $version = (string) config('services.whatsapp.api_version', 'v21.0');
                $res = Http::baseUrl("https://graph.facebook.com/{$version}")
                    ->withToken($waToken)
                    ->timeout(8)
                    ->get($waPhoneId);
                if ($res->successful()) {
                    $this->info('WhatsApp phone_number_id reachable: OK');
                } else {
                    $this->error('WhatsApp Graph API check failed: '.$res->status());
                    $healthy = false;
                }
            }
        } else {
            $this->line('WhatsApp not configured (optional).');
        }

        $ocrDriver = (string) config('capture.ocr.driver', 'fake');
        $this->info("OCR driver: {$ocrDriver}");

        return $healthy ? self::SUCCESS : self::FAILURE;
    }
}
