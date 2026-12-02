<?php

namespace App\Capture\Handlers;

use App\Actions\Capture\ConfirmDraft;
use App\Actions\Capture\CreateDraft;
use App\Actions\Capture\DetectDuplicateTransaction;
use App\Capture\ChannelManager;
use App\Capture\Channels\TelegramChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Capture\Parsers\TextTransactionParser;
use App\Capture\Presenters\DraftCardPresenter;
use App\Enums\ChannelProvider;
use App\Enums\DraftSource;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;

final class TextCaptureHandler
{
    public function __construct(
        private readonly TextTransactionParser $parser,
        private readonly CreateDraft $createDraft,
        private readonly ConfirmDraft $confirmDraft,
        private readonly DetectDuplicateTransaction $duplicates,
        private readonly DraftCardPresenter $presenter,
        private readonly ChannelManager $channels,
    ) {}

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $text,
        ?string $replyToRef = null,
    ): void {
        $channel = $this->channels->channel($identity->provider);
        $parsedResult = $this->parser->parse($text, $workspace, $identity);

        if ($parsedResult['transactions'] === []) {
            $reply = match (true) {
                $parsedResult['unsupported_intent'] === 'debt' => 'Pencatatan hutang/piutang lewat chat segera hadir! Untuk sementara, catat lewat menu Hutang & Piutang di aplikasi.',
                $parsedResult['unsupported_intent'] === 'saving' => 'Setoran tabungan lewat chat segera hadir! Untuk sementara, catat lewat menu Tabungan di aplikasi.',
                $parsedResult['future_date_rejected'] => 'Tanggal di masa depan belum didukung untuk pencatatan cepat. Gunakan tanggal hari ini atau sebelumnya.',
                default => (string) __('capture.text_unparseable', [], 'id'),
            };

            $channel->send(new OutboundMessage(
                chatId: $identity->external_id,
                text: $reply,
                replyToMessageId: $replyToRef,
            ));

            return;
        }

        $source = $identity->provider === ChannelProvider::Telegram
            ? DraftSource::Telegram
            : DraftSource::Whatsapp;

        foreach ($parsedResult['transactions'] as $parsed) {
            $draft = $this->createDraft->handle(
                workspace: $workspace,
                user: $user,
                source: $source,
                inputType: 'text',
                parsed: $parsed,
                identity: $identity,
                rawText: $text,
            );

            $duplicate = $this->duplicates->findSimilar($workspace, $parsed);
            if ($duplicate !== null) {
                $dupNote = $duplicate->note ? ' · '.TelegramChannel::escapeHtml($duplicate->note) : '';
                $ref = $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: '⚠️ Mirip dengan transaksi tadi ('.Money::format($duplicate->amount).$dupNote.'). Tetap simpan?',
                    buttons: [
                        new Button('✅ Tetap simpan', "d:{$draft->id}:ok"),
                        new Button('❌ '.__('capture.card.cancel', [], 'id'), "d:{$draft->id}:no"),
                    ],
                    replyToMessageId: $replyToRef,
                ));
                if ($ref !== null) {
                    $draft->forceFill(['channel_message_ref' => $ref])->save();
                }

                continue;
            }

            $threshold = $identity->auto_save_threshold;
            $canAutoSave = $threshold !== null
                && $parsed->confidence >= $threshold
                && $parsed->amount !== null
                && $parsed->amount > 0
                && ($parsed->type === 'transfer' || $parsed->categoryId !== null);

            if ($canAutoSave) {
                $tx = $this->confirmDraft->handle($draft);
                $ref = $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: 'Tersimpan ✅ '.Money::format($tx->amount).($tx->note ? ' · '.TelegramChannel::escapeHtml($tx->note) : ''),
                    buttons: [
                        new Button('↩ '.__('capture.card.undo', [], 'id'), "d:{$draft->id}:undo"),
                    ],
                    replyToMessageId: $replyToRef,
                ));
                if ($ref !== null) {
                    $draft->forceFill(['channel_message_ref' => $ref])->save();
                }

                continue;
            }

            $card = $this->presenter->present($draft, $identity->external_id, $replyToRef);
            $ref = $channel->send($card);
            if ($ref !== null) {
                $draft->forceFill(['channel_message_ref' => $ref])->save();
            }
        }
    }
}
