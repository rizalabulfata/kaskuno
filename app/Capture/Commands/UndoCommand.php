<?php

namespace App\Capture\Commands;

use App\Actions\Transactions\DeleteTransaction;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Enums\DraftStatus;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;

final class UndoCommand implements CommandHandler
{
    public function __construct(
        private readonly DeleteTransaction $deleteTransaction,
    ) {}

    public function names(): array
    {
        return ['undo'];
    }

    public function handle(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $args,
    ): OutboundMessage {
        $undoMinutes = (int) config('capture.undo_minutes', 10);

        $draft = CaptureDraft::query()
            ->where('identity_id', $identity->id)
            ->where('user_id', $user->id)
            ->where('status', DraftStatus::Confirmed->value)
            ->whereNotNull('transaction_id')
            ->where('confirmed_at', '>=', now()->subMinutes($undoMinutes))
            ->orderByDesc('confirmed_at')
            ->first();

        if ($draft === null || $draft->transaction === null) {
            return new OutboundMessage(
                chatId: $identity->external_id,
                text: "Tidak ada transaksi terbaru yang bisa dibatalkan (batas {$undoMinutes} menit).",
            );
        }

        $amount = $draft->transaction->amount;
        $this->deleteTransaction->handle($draft->transaction);
        $draft->forceFill([
            'status' => DraftStatus::Rejected,
            'transaction_id' => null,
        ])->save();

        return new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Transaksi '.Money::format($amount).' dibatalkan dan saldo dipulihkan.',
        );
    }
}
