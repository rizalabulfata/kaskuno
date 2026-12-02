<?php

namespace App\Jobs;

use App\Actions\Capture\ConfirmDraft;
use App\Actions\Capture\CreateDraft;
use App\Capture\ChannelManager;
use App\Capture\Channels\TelegramChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Capture\DTO\ParsedTransaction;
use App\Capture\Ocr\OcrQuotaService;
use App\Capture\Ocr\ReceiptExtractorManager;
use App\Capture\Parsers\AccountGuesser;
use App\Capture\Parsers\CategoryGuesser;
use App\Capture\Presenters\DraftCardPresenter;
use App\Capture\Storage\AttachmentStorage;
use App\Enums\ChannelProvider;
use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Models\Attachment;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessReceiptImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly int $workspaceId,
        public readonly int $userId,
        public readonly ?int $identityId = null,
        public readonly ?string $mediaRef = null,
        public readonly ?string $replyToRef = null,
        public readonly ?int $existingDraftId = null,
    ) {}

    public function handle(
        ChannelManager $channels,
        AttachmentStorage $storage,
        ReceiptExtractorManager $extractors,
        OcrQuotaService $quotas,
        CategoryGuesser $categoryGuesser,
        AccountGuesser $accountGuesser,
        CreateDraft $createDraft,
        ConfirmDraft $confirmDraft,
        DraftCardPresenter $presenter,
    ): void {
        $workspace = Workspace::query()->find($this->workspaceId);
        $user = User::query()->find($this->userId);
        if ($workspace === null || $user === null) {
            return;
        }

        $identity = $this->identityId !== null ? ChannelIdentity::query()->find($this->identityId) : null;
        $draft = $this->existingDraftId !== null ? CaptureDraft::query()->find($this->existingDraftId) : null;

        if (! $quotas->consume($user)) {
            if ($draft !== null) {
                $draft->forceFill(['status' => DraftStatus::Failed])->save();
            }
            if ($identity !== null) {
                $channels->channel($identity->provider)->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: 'Batas scan hari ini tercapai; ketik manual: <code>nama nominal</code>.',
                    replyToMessageId: $this->replyToRef,
                ));
            }

            return;
        }

        $attachment = $draft?->attachment;
        if ($attachment === null && $identity !== null && $this->mediaRef !== null) {
            $media = $channels->channel($identity->provider)->downloadMedia($this->mediaRef);
            $attachment = $storage->storeFromBytes(
                $workspace,
                $user,
                $media->bytes,
                $media->filename,
                $identity->retention_days,
            );
        }

        if ($attachment === null) {
            if ($draft !== null) {
                $draft->forceFill(['status' => DraftStatus::Failed])->save();
            }

            return;
        }

        $duplicateAttachment = Attachment::query()
            ->where('workspace_id', $workspace->id)
            ->where('sha256', $attachment->sha256)
            ->where('id', '!=', $attachment->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->exists();

        $receipt = $extractors->driver()->extract($attachment);

        $tz = $workspace->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->toDateString();
        $occurredOn = $today;
        if ($receipt->date !== null && $receipt->date <= $today) {
            $occurredOn = $receipt->date;
        }

        $noteParts = [];
        if ($receipt->merchant !== null && $receipt->merchant !== '') {
            $noteParts[] = $receipt->merchant;
        }
        if ($receipt->items !== []) {
            $noteParts[] = count($receipt->items).' item';
        }
        $note = $noteParts !== [] ? mb_substr(implode(' · ', $noteParts), 0, 255) : null;

        $guessText = trim(($receipt->merchant ?? '').' '.implode(' ', array_map(fn ($i): string => $i->name, $receipt->items)));
        $categoryGuess = $categoryGuesser->guess($workspace, 'expense', $guessText);
        $accountGuess = $accountGuesser->guess($workspace, 'expense', $receipt->paymentMethod ?? '', $identity);

        $parsed = new ParsedTransaction(
            type: 'expense',
            amount: $receipt->total,
            occurredOn: $occurredOn,
            accountId: $accountGuess['account_id'],
            toAccountId: null,
            categoryId: $categoryGuess['category_id'],
            note: $note,
            merchant: $receipt->merchant,
            items: $receipt->items,
            confidence: $receipt->confidence,
            candidateCategoryIds: $categoryGuess['candidates'],
        );

        if ($draft === null) {
            $source = $identity !== null
                ? ($identity->provider === ChannelProvider::Telegram ? DraftSource::Telegram : DraftSource::Whatsapp)
                : DraftSource::Web;

            $draft = $createDraft->handle(
                workspace: $workspace,
                user: $user,
                source: $source,
                inputType: 'image',
                parsed: $parsed,
                identity: $identity,
                rawText: $receipt->rawText !== '' ? mb_substr($receipt->rawText, 0, 1000) : null,
                attachmentId: $attachment->id,
            );
        } else {
            $draft->forceFill([
                'attachment_id' => $attachment->id,
                'parsed' => $parsed->toArray(),
                'confidence' => $parsed->confidence,
            ])->save();
        }

        if ($identity === null) {
            return;
        }

        $channel = $channels->channel($identity->provider);
        $threshold = $identity->auto_save_threshold;
        $canAutoSave = ! $duplicateAttachment
            && $threshold !== null
            && $parsed->confidence >= 50
            && $parsed->confidence >= $threshold
            && $parsed->amount !== null
            && $parsed->amount > 0
            && $parsed->categoryId !== null
            && $parsed->accountId !== null;

        if ($canAutoSave) {
            $tx = $confirmDraft->handle($draft);
            $ref = $channel->send(new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Tersimpan ✅ '.Money::format($tx->amount).($tx->note ? ' · '.TelegramChannel::escapeHtml($tx->note) : ''),
                buttons: [new Button('↩ '.__('capture.card.undo', [], 'id'), "d:{$draft->id}:undo")],
                replyToMessageId: $this->replyToRef,
            ));
            if ($ref !== null) {
                $draft->forceFill(['channel_message_ref' => $ref])->save();
            }

            return;
        }

        $card = $presenter->present($draft, $identity->external_id, $this->replyToRef);
        if ($duplicateAttachment) {
            $card = new OutboundMessage(
                chatId: $card->chatId,
                text: "⚠️ Foto struk ini mirip dengan unggahan sebelumnya.\n".$card->text,
                buttons: $card->buttons,
                replyToMessageId: $card->replyToMessageId,
            );
        }

        $ref = $channel->send($card);
        if ($ref !== null) {
            $draft->forceFill(['channel_message_ref' => $ref])->save();
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->existingDraftId !== null) {
            $draft = CaptureDraft::query()->find($this->existingDraftId);
            if ($draft !== null && $draft->status === DraftStatus::Pending) {
                $draft->forceFill(['status' => DraftStatus::Failed])->save();
            }
        }

        if ($this->identityId !== null) {
            $identity = ChannelIdentity::query()->find($this->identityId);
            if ($identity !== null) {
                $draft = CaptureDraft::query()->create([
                    'workspace_id' => $this->workspaceId,
                    'user_id' => $this->userId,
                    'identity_id' => $identity->id,
                    'source' => $identity->provider === ChannelProvider::Telegram ? DraftSource::Telegram : DraftSource::Whatsapp,
                    'input_type' => 'image',
                    'parsed' => [
                        'type' => 'expense',
                        'amount' => null,
                        'occurred_on' => now()->toDateString(),
                    ],
                    'confidence' => 0,
                    'status' => DraftStatus::Pending,
                    'expires_at' => now()->addHours((int) config('capture.draft_ttl_hours', 24)),
                ]);

                app(ChannelManager::class)->channel($identity->provider)->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: 'Maaf, struk tidak terbaca. Kamu bisa isi nominal manual.',
                    buttons: [
                        new Button('✏️ Isi manual', "d:{$draft->id}:amt"),
                    ],
                    replyToMessageId: $this->replyToRef,
                ));
            }
        }
    }
}
