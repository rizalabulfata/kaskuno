<?php

namespace App\Capture\Handlers;

use App\Capture\ChannelManager;
use App\Capture\DTO\OutboundMessage;
use App\Capture\Parsers\AmountParser;
use App\Capture\Parsers\DateParser;
use App\Capture\Presenters\DraftCardPresenter;
use App\Enums\DraftStatus;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use Carbon\CarbonImmutable;

final class ReplyStateHandler
{
    public function __construct(
        private readonly AmountParser $amounts,
        private readonly DateParser $dates,
        private readonly DraftCardPresenter $presenter,
        private readonly ChannelManager $channels,
    ) {}

    /**
     * Handle a pending reply state if active and within the 5-minute window.
     * Returns true if the message was consumed by the reply state machine.
     */
    public function tryHandle(ChannelIdentity $identity, string $text): bool
    {
        $draft = CaptureDraft::query()
            ->where('identity_id', $identity->id)
            ->where('status', DraftStatus::Pending->value)
            ->whereNotNull('state')
            ->orderByDesc('updated_at')
            ->first();

        if ($draft === null || ! isset($draft->state['awaiting'])) {
            return false;
        }

        $requestedAt = isset($draft->state['requested_at'])
            ? CarbonImmutable::parse($draft->state['requested_at'])
            : null;

        if ($requestedAt === null || $requestedAt->lt(now()->subMinutes(5))) {
            $draft->forceFill(['state' => null])->save();

            return false;
        }

        $field = $draft->state['awaiting'];
        $attempts = (int) ($draft->state['attempts'] ?? 0);
        $channel = $this->channels->channel($identity->provider);
        $parsed = $draft->parsed;

        $valid = false;
        if ($field === 'amount') {
            $amount = $this->amounts->parse($text);
            if ($amount !== null && $amount > 0) {
                $parsed['amount'] = $amount;
                $valid = true;
            }
        } elseif ($field === 'date') {
            $timezone = $draft->workspace->timezone ?: 'Asia/Jakarta';
            $dateResult = $this->dates->extract($text, $timezone);
            if ($dateResult !== null && $dateResult['matched']) {
                $parsed['occurred_on'] = $dateResult['date'];
                $valid = true;
            }
        } elseif ($field === 'note') {
            $clean = trim($text);
            if ($clean !== '') {
                $parsed['note'] = mb_substr($clean, 0, 255);
                $valid = true;
            }
        }

        if (! $valid) {
            if ($attempts >= 1) {
                $draft->forceFill(['state' => null])->save();
                $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: 'Perubahan dibatalkan karena format belum sesuai.',
                ));

                return true;
            }

            $draft->forceFill([
                'state' => [
                    'awaiting' => $field,
                    'attempts' => $attempts + 1,
                    'requested_at' => $requestedAt->toIso8601String(),
                ],
            ])->save();

            $hint = match ($field) {
                'amount' => 'Nominal belum terbaca. Contoh: 35rb atau 125.000. Coba lagi atau ketik /batal.',
                'date' => 'Tanggal belum terbaca (tidak boleh masa depan). Contoh: kemarin, 12/11. Coba lagi atau ketik /batal.',
                default => 'Catatan tidak boleh kosong. Coba lagi atau ketik /batal.',
            };

            $channel->send(new OutboundMessage(
                chatId: $identity->external_id,
                text: $hint,
            ));

            return true;
        }

        $draft->forceFill([
            'parsed' => $parsed,
            'state' => null,
        ])->save();

        $card = $this->presenter->present($draft->fresh() ?? $draft, $identity->external_id);
        if ($draft->channel_message_ref !== null) {
            $channel->edit($draft->channel_message_ref, $card);
        } else {
            $ref = $channel->send($card);
            if ($ref !== null) {
                $draft->forceFill(['channel_message_ref' => $ref])->save();
            }
        }

        return true;
    }
}
