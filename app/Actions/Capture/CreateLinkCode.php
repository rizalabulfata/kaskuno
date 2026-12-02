<?php

namespace App\Actions\Capture;

use App\Enums\ChannelProvider;
use App\Models\ChannelLinkCode;
use App\Models\User;

final class CreateLinkCode
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * @return array{code: string, expires_at: string}
     */
    public function handle(User $user, ?ChannelProvider $provider = null): array
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < 6; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        $expiresAt = now()->addMinutes(10);

        ChannelLinkCode::query()->create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $code),
            'provider' => $provider,
            'expires_at' => $expiresAt,
        ]);

        return [
            'code' => $code,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }
}
