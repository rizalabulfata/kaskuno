<?php

namespace App\Capture\Presenters;

use App\Capture\Channels\TelegramChannel;
use App\Capture\DTO\Button;
use App\Capture\DTO\OutboundMessage;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Support\Money;
use Carbon\CarbonImmutable;

final class DraftCardPresenter
{
    public function present(CaptureDraft $draft, string $chatId, ?string $replyTo = null): OutboundMessage
    {
        $parsed = $draft->parsed;
        $type = (string) ($parsed['type'] ?? 'expense');
        $amount = isset($parsed['amount']) ? (int) $parsed['amount'] : null;
        $occurredOn = (string) ($parsed['occurred_on'] ?? now()->toDateString());
        $note = isset($parsed['note']) && $parsed['note'] !== '' ? (string) $parsed['note'] : null;

        $typeLabel = match ($type) {
            TransactionType::Income->value => 'Pemasukan',
            TransactionType::Transfer->value => 'Transfer',
            default => 'Pengeluaran',
        };

        $amountText = $amount !== null && $amount > 0 ? Money::format($amount) : 'Nominal belum jelas';

        $accountName = 'Belum dipilih';
        if (isset($parsed['account_id'])) {
            $account = Account::query()
                ->where('workspace_id', $draft->workspace_id)
                ->find((int) $parsed['account_id']);
            if ($account !== null) {
                $accountName = $account->name;
            }
        }

        $categoryOrTarget = 'Belum dipilih';
        if ($type === TransactionType::Transfer->value) {
            $toAccountName = 'Belum dipilih';
            if (isset($parsed['to_account_id'])) {
                $toAccount = Account::query()
                    ->where('workspace_id', $draft->workspace_id)
                    ->find((int) $parsed['to_account_id']);
                if ($toAccount !== null) {
                    $toAccountName = $toAccount->name;
                }
            }
            $categoryOrTarget = "{$accountName} -> {$toAccountName}";
        } elseif (isset($parsed['category_id'])) {
            $category = Category::query()
                ->where('workspace_id', $draft->workspace_id)
                ->find((int) $parsed['category_id']);
            if ($category !== null) {
                $categoryOrTarget = $category->name;
            }
        }

        $dateLabel = $this->formatDateLabel($occurredOn, $draft->workspace->timezone ?? 'Asia/Jakarta');

        $lines = [
            "🧾 <b>{$typeLabel}</b> · {$amountText}",
        ];

        if ($type === TransactionType::Transfer->value) {
            $lines[] = '💳 '.TelegramChannel::escapeHtml($categoryOrTarget);
        } else {
            $lines[] = '🏷 '.TelegramChannel::escapeHtml($categoryOrTarget).'  ·  💳 '.TelegramChannel::escapeHtml($accountName);
        }

        $dateLine = "📅 {$dateLabel}";
        if ($note !== null) {
            $dateLine .= '  ·  📝 '.TelegramChannel::escapeHtml($note);
        }
        $lines[] = $dateLine;
        $lines[] = 'Workspace: '.TelegramChannel::escapeHtml($draft->workspace->name);

        if ($draft->confidence < 50) {
            $lines[] = '⚠️ '.__('capture.card.low_confidence', [], 'id');
        }

        return new OutboundMessage(
            chatId: $chatId,
            text: implode("\n", $lines),
            buttons: [
                new Button('✅ '.__('capture.card.confirm', [], 'id'), "d:{$draft->id}:ok"),
                new Button('✏️ '.__('capture.card.edit', [], 'id'), "d:{$draft->id}:edit"),
                new Button('❌ '.__('capture.card.cancel', [], 'id'), "d:{$draft->id}:no"),
            ],
            replyToMessageId: $replyTo,
        );
    }

    private function formatDateLabel(string $isoDate, string $timezone): string
    {
        $today = CarbonImmutable::now($timezone)->toDateString();
        $yesterday = CarbonImmutable::now($timezone)->subDay()->toDateString();

        if ($isoDate === $today) {
            return 'Hari ini';
        }
        if ($isoDate === $yesterday) {
            return 'Kemarin';
        }

        return CarbonImmutable::parse($isoDate)->format('d M Y');
    }
}
