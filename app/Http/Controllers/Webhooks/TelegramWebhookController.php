<?php

namespace App\Http\Controllers\Webhooks;

use App\Capture\ChannelManager;
use App\Enums\ChannelProvider;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessInboundMessage;
use App\Models\InboundMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, ChannelManager $channels): Response
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $channel = $channels->channel(ChannelProvider::Telegram);
        if (! $channel->verify($request)) {
            abort(403);
        }

        try {
            $messages = $channel->parse($request);
            foreach ($messages as $dto) {
                $record = InboundMessage::recordIfNew(
                    provider: ChannelProvider::Telegram,
                    providerMessageId: $dto->providerMessageId,
                    externalChatId: $dto->externalChatId,
                    type: $dto->type,
                    payload: [
                        'text' => $dto->text,
                        'callback_data' => $dto->callbackData,
                        'callback_id' => $dto->callbackId,
                        'media_ref' => $dto->mediaRef,
                        'reply_to_ref' => $dto->replyToRef,
                        'username' => $dto->externalUsername,
                        'meta' => $dto->rawPayload,
                    ],
                );

                if ($record !== null) {
                    ProcessInboundMessage::dispatch($record->id)
                        ->onQueue((string) config('capture.queue', 'capture'));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response('ok', 200);
    }
}
