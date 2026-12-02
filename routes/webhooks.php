<?php

use App\Http\Controllers\Webhooks\TelegramWebhookController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:webhooks'])->group(function (): void {
    Route::post('webhooks/telegram', TelegramWebhookController::class)
        ->name('webhooks.telegram');

    Route::match(['get', 'post'], 'webhooks/whatsapp', WhatsAppWebhookController::class)
        ->name('webhooks.whatsapp');
});
