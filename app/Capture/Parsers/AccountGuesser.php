<?php

namespace App\Capture\Parsers;

use App\Enums\DraftStatus;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;

final class AccountGuesser
{
    private const ALIASES = [
        'bca' => ['bca', 'bank bca'],
        'bri' => ['bri', 'bank bri'],
        'bni' => ['bni', 'bank bni'],
        'mandiri' => ['mandiri', 'livin'],
        'bsi' => ['bsi'],
        'jago' => ['jago', 'bank jago'],
        'seabank' => ['seabank'],
        'gopay' => ['gopay', 'go-pay'],
        'ovo' => ['ovo'],
        'dana' => ['dana'],
        'shopeepay' => ['shopeepay', 'spay'],
        'tunai' => ['tunai', 'cash', 'dompet', 'kas'],
    ];

    /**
     * @return array{account_id: int|null, to_account_id: int|null, matched_tokens: list<string>, confidence: int}
     */
    public function guess(
        Workspace $workspace,
        string $type,
        string $text,
        ?ChannelIdentity $identity = null,
    ): array {
        /** @var list<array{id: int, name: string}> $accounts */
        $accounts = Cache::remember(
            "capture:accounts:{$workspace->id}",
            now()->addMinutes(5),
            fn (): array => array_values(
                Account::query()
                    ->inWorkspace($workspace)
                    ->active()
                    ->orderBy('sort_order')
                    ->get(['id', 'name'])
                    ->map(static fn (Account $a): array => ['id' => $a->id, 'name' => $a->name])
                    ->all(),
            ),
        );

        if ($accounts === []) {
            return ['account_id' => null, 'to_account_id' => null, 'matched_tokens' => [], 'confidence' => 0];
        }

        $lower = mb_strtolower($text);

        if ($type === 'transfer' && preg_match('/(?:transfer|pindah|tf)\s+(?:dari\s+)?([a-z0-9\s]+?)\s+ke\s+([a-z0-9\s]+)/iu', $lower, $m) === 1) {
            $from = $this->matchAccountInSegment($accounts, $m[1]);
            $to = $this->matchAccountInSegment($accounts, $m[2]);

            $fromAcc = $from['account'] ?? $this->fallbackAccount($accounts, $workspace, $identity);
            $toAcc = $to['account'];
            if ($toAcc === null) {
                foreach ($accounts as $candidate) {
                    if ($candidate['id'] !== ($fromAcc['id'] ?? null)) {
                        $toAcc = $candidate;
                        break;
                    }
                }
            }

            $tokens = array_values(array_filter([$from['token'], $to['token']]));

            return [
                'account_id' => $fromAcc['id'] ?? null,
                'to_account_id' => $toAcc['id'] ?? null,
                'matched_tokens' => $tokens,
                'confidence' => $tokens !== [] ? 90 : 50,
            ];
        }

        $matched = $this->matchAccountInSegment($accounts, $lower);
        if ($matched['account'] !== null) {
            return [
                'account_id' => $matched['account']['id'],
                'to_account_id' => null,
                'matched_tokens' => $matched['token'] !== null ? [$matched['token']] : [],
                'confidence' => 95,
            ];
        }

        $fallback = $this->fallbackAccount($accounts, $workspace, $identity);

        return [
            'account_id' => $fallback['id'] ?? null,
            'to_account_id' => null,
            'matched_tokens' => [],
            'confidence' => $fallback !== null ? 55 : 0,
        ];
    }

    /**
     * @param  list<array{id: int, name: string}>  $accounts
     * @return array{account: array{id: int, name: string}|null, token: string|null}
     */
    private function matchAccountInSegment(array $accounts, string $segment): array
    {
        foreach ($accounts as $account) {
            $nameLower = mb_strtolower($account['name']);
            if ($nameLower !== '' && preg_match('/\b'.preg_quote($nameLower, '/').'\b/u', $segment) === 1) {
                return ['account' => $account, 'token' => $nameLower];
            }

            foreach (self::ALIASES as $canonical => $aliases) {
                if (! str_contains($nameLower, $canonical)) {
                    continue;
                }
                foreach ($aliases as $alias) {
                    if (preg_match('/\b'.preg_quote($alias, '/').'\b/u', $segment) === 1) {
                        return ['account' => $account, 'token' => $alias];
                    }
                }
            }
        }

        return ['account' => null, 'token' => null];
    }

    /**
     * @param  list<array{id: int, name: string}>  $accounts
     * @return array{id: int, name: string}|null
     */
    private function fallbackAccount(
        array $accounts,
        Workspace $workspace,
        ?ChannelIdentity $identity,
    ): ?array {
        if ($identity !== null && $identity->account_id !== null) {
            foreach ($accounts as $account) {
                if ($account['id'] === $identity->account_id) {
                    return $account;
                }
            }
        }

        if ($identity !== null) {
            $lastDraft = CaptureDraft::query()
                ->where('workspace_id', $workspace->id)
                ->where('identity_id', $identity->id)
                ->where('status', DraftStatus::Confirmed->value)
                ->orderByDesc('confirmed_at')
                ->first(['parsed']);

            $lastAccountId = $lastDraft->parsed['account_id'] ?? null;
            if ($lastAccountId !== null) {
                foreach ($accounts as $account) {
                    if ($account['id'] === (int) $lastAccountId) {
                        return $account;
                    }
                }
            }
        }

        return $accounts[0] ?? null;
    }
}
