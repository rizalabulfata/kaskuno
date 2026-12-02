<?php

namespace App\Actions\Capture;

use App\Enums\ChannelProvider;
use App\Models\ChannelIdentity;
use App\Models\ChannelLinkCode;
use Illuminate\Support\Facades\DB;

final class LinkChannelIdentity
{
    /**
     * @return array{ok: bool, message: string, identity?: ChannelIdentity}
     */
    public function handle(
        ChannelProvider $provider,
        string $externalId,
        string $rawCode,
        ?string $username = null,
    ): array {
        $normalized = strtoupper(trim($rawCode));
        $hash = hash('sha256', $normalized);

        return DB::transaction(function () use ($provider, $externalId, $hash, $username): array {
            $linkCode = ChannelLinkCode::query()
                ->where('code_hash', $hash)
                ->lockForUpdate()
                ->first();

            if ($linkCode === null || ! $linkCode->isUsable()) {
                return [
                    'ok' => false,
                    'message' => __('capture.link_invalid', [], 'id'),
                ];
            }

            if ($linkCode->provider !== null && $linkCode->provider !== $provider) {
                return [
                    'ok' => false,
                    'message' => __('capture.link_invalid', [], 'id'),
                ];
            }

            $existing = ChannelIdentity::query()
                ->where('provider', $provider->value)
                ->where('external_id', $externalId)
                ->first();

            if ($existing !== null && $existing->user_id !== $linkCode->user_id) {
                return [
                    'ok' => false,
                    'message' => __('capture.link_conflict', [], 'id'),
                ];
            }

            $user = $linkCode->user;
            if ($existing === null) {
                $max = (int) config('capture.limits.max_identities_per_provider', 3);
                $count = ChannelIdentity::query()
                    ->where('user_id', $user->id)
                    ->where('provider', $provider->value)
                    ->count();

                if ($count >= $max) {
                    return [
                        'ok' => false,
                        'message' => __('capture.link_limit', [], 'id'),
                    ];
                }
            }

            $defaultWorkspaceId = $user->current_workspace_id ?? $user->personalWorkspace()?->id;

            $identity = ChannelIdentity::query()->updateOrCreate(
                [
                    'provider' => $provider->value,
                    'external_id' => $externalId,
                ],
                [
                    'user_id' => $user->id,
                    'external_username' => $username,
                    'default_workspace_id' => $existing !== null
                        ? ($existing->default_workspace_id ?? $defaultWorkspaceId)
                        : $defaultWorkspaceId,
                    'locale' => 'id',
                    'verified_at' => now(),
                    'last_seen_at' => now(),
                ],
            );

            $linkCode->forceFill(['used_at' => now()])->save();

            return [
                'ok' => true,
                'message' => __('capture.link_success', [], 'id'),
                'identity' => $identity,
            ];
        });
    }
}
