<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Capture\CreateLinkCode;
use App\Capture\ChannelManager;
use App\Capture\DTO\OutboundMessage;
use App\Enums\ChannelProvider;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ChannelIdentity;
use App\Models\InboundMessage;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChannelLinkController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        abort_unless($user !== null, 403);

        $identities = ChannelIdentity::query()
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->map(function (ChannelIdentity $identity): array {
                return [
                    'id' => $identity->id,
                    'provider' => $identity->provider->value,
                    'provider_label' => $identity->provider->label(),
                    'external_id' => $identity->external_id,
                    'external_username' => $identity->external_username,
                    'default_workspace_id' => $identity->default_workspace_id,
                    'account_id' => $identity->account_id,
                    'auto_save_threshold' => $identity->auto_save_threshold,
                    'retention_days' => $identity->retention_days,
                    'last_seen_at' => $identity->last_seen_at?->toIso8601String(),
                ];
            })
            ->values();

        $workspaces = $user->workspaces()
            ->whereNull('workspaces.archived_at')
            ->orderBy('workspaces.id')
            ->get(['workspaces.id', 'workspaces.name'])
            ->map(fn (Workspace $w): array => ['id' => $w->id, 'name' => $w->name])
            ->values();

        $workspace = Workspace::current();
        $accounts = $workspace !== null
            ? Account::query()->inWorkspace($workspace)->active()->orderBy('sort_order')->get(['id', 'name'])
            : collect();

        $identityIds = $identities->pluck('id')->all();
        $recentLogs = $identityIds === []
            ? []
            : InboundMessage::query()
                ->whereIn('identity_id', $identityIds)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(function (InboundMessage $msg): array {
                    return [
                        'id' => $msg->id,
                        'provider' => $msg->provider->label(),
                        'type' => $msg->type->value,
                        'status' => $msg->status->value,
                        'error' => $msg->error,
                        'received_at' => $msg->received_at->toIso8601String(),
                    ];
                })
                ->values()
                ->all();

        return Inertia::render('settings/Channels', [
            'identities' => $identities,
            'workspaces' => $workspaces,
            'accounts' => $accounts,
            'recentLogs' => $recentLogs,
            'botConfig' => [
                'telegram_username' => config('services.telegram.username'),
                'whatsapp_number' => config('services.whatsapp.business_number'),
            ],
            'linkCode' => session('link_code'),
        ]);
    }

    public function storeCode(Request $request, CreateLinkCode $action): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        abort_unless($user !== null, 403);

        /** @var array{provider?: string|null} $validated */
        $validated = $request->validate([
            'provider' => ['nullable', 'string', Rule::enum(ChannelProvider::class)],
        ]);

        $provider = isset($validated['provider'])
            ? ChannelProvider::from($validated['provider'])
            : null;

        $generated = $action->handle($user, $provider);

        return back()->with('link_code', [
            'code' => $generated['code'],
            'expires_at' => $generated['expires_at'],
            'provider' => $provider?->value,
        ])->with('toast', [
            'type' => 'success',
            'message' => 'Kode tautan dibuat. Berlaku 10 menit.',
        ]);
    }

    public function update(Request $request, ChannelIdentity $identity): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        abort_unless($user !== null && $identity->user_id === $user->id, 403);

        /** @var array{default_workspace_id?: int|null, account_id?: int|null, auto_save_threshold?: int|null, retention_days?: int|null} $validated */
        $validated = $request->validate([
            'default_workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'auto_save_threshold' => ['nullable', 'integer', Rule::in([80, 90])],
            'retention_days' => ['nullable', 'integer', Rule::in([0, 30])],
        ]);

        if (isset($validated['default_workspace_id'])) {
            $isMember = $user->workspaces()
                ->where('workspaces.id', $validated['default_workspace_id'])
                ->exists();
            abort_unless($isMember, 403);
        }

        $identity->update($validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Pengaturan chat disimpan.',
        ]);
    }

    public function destroy(Request $request, ChannelIdentity $identity): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        abort_unless($user !== null && $identity->user_id === $user->id, 403);

        $identity->delete();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Tautan akun chat diputus.',
        ]);
    }

    public function test(Request $request, ChannelIdentity $identity, ChannelManager $channels): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        abort_unless($user !== null && $identity->user_id === $user->id, 403);

        $channels->channel($identity->provider)->send(new OutboundMessage(
            chatId: $identity->external_id,
            text: 'Tes koneksi dari KasKuno berhasil! Kamu bisa mulai mencatat transaksi di sini.',
        ));

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Pesan tes dikirim.',
        ]);
    }
}
