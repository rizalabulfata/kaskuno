<?php

namespace App\Actions\Capture;

use App\Capture\ChannelManager;
use App\Capture\DTO\OutboundMessage;
use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Models\CaptureDraft;
use Throwable;

final class ExpireDrafts
{
    public function __construct(
        private readonly ChannelManager $channels,
    ) {}

    public function handle(): int
    {
        $expired = CaptureDraft::query()
            ->where('status', DraftStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->with('identity')
            ->get();

        $count = 0;
        foreach ($expired as $draft) {
            $draft->forceFill([
                'status' => DraftStatus::Expired,
                'state' => null,
            ])->save();
            $count++;

            if (
                $draft->source !== DraftSource::Web
                && $draft->channel_message_ref !== null
                && $draft->identity !== null
            ) {
                try {
                    $this->channels
                        ->channel($draft->identity->provider)
                        ->edit($draft->channel_message_ref, new OutboundMessage(
                            chatId: $draft->identity->external_id,
                            text: (string) __('capture.card.expired', [], 'id'),
                        ));
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }

        return $count;
    }
}
