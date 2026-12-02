<?php

namespace App\Capture\Handlers;

use App\Actions\Capture\ConfirmDraft;
use App\Actions\Capture\RejectDraft;
use App\Actions\Transactions\DeleteTransaction;
use App\Capture\ChannelManager;
use App\Capture\Channels\TelegramChannel;
use App\Capture\Contracts\ChatChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Capture\Presenters\DraftCardPresenter;
use App\Enums\CategoryType;
use App\Enums\DraftStatus;
use App\Enums\WorkspacePermission;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

final class CallbackHandler
{
    private const PAGE_SIZE = 8;

    public function __construct(
        private readonly ChannelManager $channels,
        private readonly ConfirmDraft $confirmDraft,
        private readonly RejectDraft $rejectDraft,
        private readonly DeleteTransaction $deleteTransaction,
        private readonly DraftCardPresenter $presenter,
    ) {}

    public function handle(
        ChannelIdentity $identity,
        User $user,
        ?string $callbackId,
        string $data,
        ?string $messageRef = null,
    ): void {
        $channel = $this->channels->channel($identity->provider);

        if ($callbackId !== null && $callbackId !== '') {
            $channel->answerCallback($callbackId);
        }

        if (str_starts_with($data, 'w:')) {
            $this->handleSwitchWorkspace($identity, $user, $channel, (int) substr($data, 2));

            return;
        }

        $parts = explode(':', $data);
        if ($parts[0] !== 'd' || ! isset($parts[1], $parts[2])) {
            return;
        }

        $draftId = (int) $parts[1];
        $action = $parts[2];
        $arg = $parts[3] ?? null;
        $arg2 = $parts[4] ?? null;

        $draft = CaptureDraft::query()->find($draftId);
        if ($draft === null || $draft->user_id !== $user->id) {
            return;
        }

        $targetRef = $messageRef ?? $draft->channel_message_ref;

        if ($action === 'undo') {
            $this->handleUndo($identity, $draft, $channel, $targetRef);

            return;
        }

        if ($draft->status !== DraftStatus::Pending) {
            $this->respond($channel, $identity->external_id, $targetRef, new OutboundMessage(
                chatId: $identity->external_id,
                text: (string) __('capture.not_found_draft', [], 'id'),
            ));

            return;
        }

        if ($draft->isExpired()) {
            $draft->forceFill(['status' => DraftStatus::Expired, 'state' => null])->save();
            $this->respond($channel, $identity->external_id, $targetRef, new OutboundMessage(
                chatId: $identity->external_id,
                text: (string) __('capture.expired_draft', [], 'id'),
            ));

            return;
        }

        match ($action) {
            'ok' => $this->handleConfirm($identity, $draft, $channel, $targetRef),
            'no' => $this->handleReject($identity, $draft, $channel, $targetRef),
            'card' => $this->respond($channel, $identity->external_id, $targetRef, $this->presenter->present($draft, $identity->external_id)),
            'edit' => $this->showEditMenu($identity, $draft, $channel, $targetRef),
            'cat' => $arg !== null
                ? $this->selectCategory($identity, $draft, $channel, $targetRef, (int) $arg)
                : $this->showCategoryPicker($identity, $draft, $channel, $targetRef, 0),
            'acc' => $arg !== null
                ? $this->selectAccount($identity, $draft, $channel, $targetRef, (int) $arg)
                : $this->showAccountPicker($identity, $draft, $channel, $targetRef, 0),
            'ws' => $arg !== null
                ? $this->selectDraftWorkspace($identity, $user, $draft, $channel, $targetRef, (int) $arg)
                : $this->showWorkspacePicker($identity, $user, $draft, $channel, $targetRef),
            'pg' => match ($arg) {
                'cat' => $this->showCategoryPicker($identity, $draft, $channel, $targetRef, (int) ($arg2 ?? 0)),
                'acc' => $this->showAccountPicker($identity, $draft, $channel, $targetRef, (int) ($arg2 ?? 0)),
                default => null,
            },
            'amt', 'dat', 'note' => $this->startReplyState($identity, $draft, $channel, $targetRef, $action),
            default => null,
        };
    }

    private function handleConfirm(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref): void
    {
        try {
            $tx = $this->confirmDraft->handle($draft);
            $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Tersimpan ✅ '.Money::format($tx->amount).($tx->note ? ' · '.TelegramChannel::escapeHtml($tx->note) : ''),
                buttons: [
                    new Button('↩ '.__('capture.card.undo', [], 'id'), "d:{$draft->id}:undo"),
                ],
            ));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? __('capture.unexpected_error', [], 'id');
            $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
                chatId: $identity->external_id,
                text: '⚠️ '.TelegramChannel::escapeHtml((string) $msg),
                buttons: [new Button('↩ Kembali', "d:{$draft->id}:card")],
            ));
        }
    }

    private function handleReject(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref): void
    {
        $this->rejectDraft->handle($draft);
        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: (string) __('capture.card.rejected', [], 'id'),
        ));
    }

    private function handleUndo(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref): void
    {
        $undoMinutes = (int) config('capture.undo_minutes', 10);
        if (
            $draft->status !== DraftStatus::Confirmed
            || $draft->transaction === null
            || $draft->confirmed_at === null
            || $draft->confirmed_at->lt(now()->subMinutes($undoMinutes))
        ) {
            $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
                chatId: $identity->external_id,
                text: "Batas waktu urungkan ({$undoMinutes} menit) sudah lewat.",
            ));

            return;
        }

        $amount = $draft->transaction->amount;
        $this->deleteTransaction->handle($draft->transaction);
        $draft->forceFill([
            'status' => DraftStatus::Rejected,
            'transaction_id' => null,
        ])->save();

        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: '↩ Transaksi '.Money::format($amount).' dibatalkan dan saldo dipulihkan.',
        ));
    }

    private function showEditMenu(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref): void
    {
        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Pilih bagian yang ingin diubah:',
            buttons: [
                new Button('🏷 Kategori', "d:{$draft->id}:cat"),
                new Button('💳 Akun', "d:{$draft->id}:acc"),
                new Button('💰 Nominal', "d:{$draft->id}:amt"),
                new Button('📅 Tanggal', "d:{$draft->id}:dat"),
                new Button('📝 Catatan', "d:{$draft->id}:note"),
                new Button('🗂 Workspace', "d:{$draft->id}:ws"),
                new Button('↩ Kembali', "d:{$draft->id}:card"),
            ],
        ));
    }

    private function showCategoryPicker(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref, int $page): void
    {
        $type = ($draft->parsed['type'] ?? 'expense') === 'income'
            ? CategoryType::Income
            : CategoryType::Expense;

        $all = Category::query()
            ->inWorkspace($draft->workspace)
            ->where('type', $type->value)
            ->where('is_system', false)
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        $candidateIds = $draft->parsed['candidate_category_ids'] ?? [];
        $sorted = $all->sortBy(function (Category $c) use ($candidateIds): int {
            $pos = array_search($c->id, $candidateIds, true);

            return $pos === false ? 1000 + $c->id : (int) $pos;
        })->values();

        $offset = max(0, $page) * self::PAGE_SIZE;
        $slice = $sorted->slice($offset, self::PAGE_SIZE);
        $hasNext = $sorted->count() > ($offset + self::PAGE_SIZE);

        $buttons = [];
        foreach ($slice as $cat) {
            $buttons[] = new Button($cat->name, "d:{$draft->id}:cat:{$cat->id}");
        }
        if ($hasNext) {
            $buttons[] = new Button('Lainnya…', "d:{$draft->id}:pg:cat:".($page + 1));
        }
        $buttons[] = new Button('↩ Kembali', "d:{$draft->id}:edit");

        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Pilih kategori:',
            buttons: $buttons,
        ));
    }

    private function selectCategory(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref, int $categoryId): void
    {
        $cat = Category::query()->inWorkspace($draft->workspace)->active()->find($categoryId);
        if ($cat !== null) {
            $parsed = $draft->parsed;
            $parsed['category_id'] = $cat->id;
            $draft->forceFill(['parsed' => $parsed])->save();
        }

        $this->respond($channel, $identity->external_id, $ref, $this->presenter->present($draft->fresh() ?? $draft, $identity->external_id));
    }

    private function showAccountPicker(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref, int $page): void
    {
        $all = Account::query()
            ->inWorkspace($draft->workspace)
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        $offset = max(0, $page) * self::PAGE_SIZE;
        $slice = $all->slice($offset, self::PAGE_SIZE);
        $hasNext = $all->count() > ($offset + self::PAGE_SIZE);

        $buttons = [];
        foreach ($slice as $acc) {
            $buttons[] = new Button($acc->name, "d:{$draft->id}:acc:{$acc->id}");
        }
        if ($hasNext) {
            $buttons[] = new Button('Lainnya…', "d:{$draft->id}:pg:acc:".($page + 1));
        }
        $buttons[] = new Button('↩ Kembali', "d:{$draft->id}:edit");

        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Pilih akun:',
            buttons: $buttons,
        ));
    }

    private function selectAccount(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref, int $accountId): void
    {
        $acc = Account::query()->inWorkspace($draft->workspace)->active()->find($accountId);
        if ($acc !== null) {
            $parsed = $draft->parsed;
            $parsed['account_id'] = $acc->id;
            $draft->forceFill(['parsed' => $parsed])->save();
        }

        $this->respond($channel, $identity->external_id, $ref, $this->presenter->present($draft->fresh() ?? $draft, $identity->external_id));
    }

    private function showWorkspacePicker(ChannelIdentity $identity, User $user, CaptureDraft $draft, ChatChannel $channel, ?string $ref): void
    {
        $workspaces = $user->workspaces()
            ->whereNull('workspaces.archived_at')
            ->orderBy('workspaces.id')
            ->get();

        $buttons = [];
        foreach ($workspaces as $ws) {
            if ($user->hasWorkspacePermission($ws, WorkspacePermission::CreateTransaction)) {
                $prefix = $ws->id === $draft->workspace_id ? '✓ ' : '';
                $buttons[] = new Button($prefix.$ws->name, "d:{$draft->id}:ws:{$ws->id}");
            }
        }
        $buttons[] = new Button('↩ Kembali', "d:{$draft->id}:edit");

        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Pilih workspace untuk transaksi ini:',
            buttons: $buttons,
        ));
    }

    private function selectDraftWorkspace(ChannelIdentity $identity, User $user, CaptureDraft $draft, ChatChannel $channel, ?string $ref, int $workspaceId): void
    {
        $ws = Workspace::query()->whereNull('archived_at')->find($workspaceId);
        if ($ws !== null && $user->hasWorkspacePermission($ws, WorkspacePermission::CreateTransaction)) {
            $firstAccount = Account::query()->inWorkspace($ws)->active()->orderBy('sort_order')->first();
            $parsed = $draft->parsed;
            $parsed['account_id'] = $firstAccount?->id;
            $parsed['category_id'] = null;

            $draft->forceFill([
                'workspace_id' => $ws->id,
                'parsed' => $parsed,
            ])->save();
        }

        $this->respond($channel, $identity->external_id, $ref, $this->presenter->present($draft->fresh() ?? $draft, $identity->external_id));
    }

    private function startReplyState(ChannelIdentity $identity, CaptureDraft $draft, ChatChannel $channel, ?string $ref, string $action): void
    {
        $field = match ($action) {
            'amt' => 'amount',
            'dat' => 'date',
            default => 'note',
        };

        $draft->forceFill([
            'state' => [
                'awaiting' => $field,
                'attempts' => 0,
                'requested_at' => now()->toIso8601String(),
            ],
        ])->save();

        $prompt = match ($field) {
            'amount' => 'Balas pesan ini dengan nominal baru (contoh: 35rb atau 125.000). Ketik /batal untuk membatalkan.',
            'date' => 'Balas pesan ini dengan tanggal baru (contoh: kemarin, 12/11, atau 12 nov). Ketik /batal untuk membatalkan.',
            default => 'Balas pesan ini dengan catatan baru (maksimal 255 karakter). Ketik /batal untuk membatalkan.',
        };

        $this->respond($channel, $identity->external_id, $ref, new OutboundMessage(
            chatId: $identity->external_id,
            text: $prompt,
            buttons: [new Button('↩ Kembali', "d:{$draft->id}:card")],
        ));
    }

    private function handleSwitchWorkspace(ChannelIdentity $identity, User $user, ChatChannel $channel, int $wsId): void
    {
        $ws = Workspace::query()->whereNull('archived_at')->find($wsId);
        if ($ws !== null && $user->roleIn($ws) !== null) {
            $identity->forceFill(['default_workspace_id' => $ws->id])->save();
            $channel->send(new OutboundMessage(
                chatId: $identity->external_id,
                text: 'Workspace chat diubah ke: <b>'.TelegramChannel::escapeHtml($ws->name).'</b>',
            ));
        }
    }

    private function respond(ChatChannel $channel, string $chatId, ?string $ref, OutboundMessage $message): void
    {
        if ($ref !== null && $ref !== '') {
            $channel->edit($ref, $message);

            return;
        }

        $channel->send($message);
    }
}
