<?php

namespace Database\Factories;

use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Models\CaptureDraft;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaptureDraft>
 */
class CaptureDraftFactory extends Factory
{
    protected $model = CaptureDraft::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'identity_id' => null,
            'source' => DraftSource::Telegram,
            'input_type' => 'text',
            'raw_text' => 'kopi 20rb',
            'attachment_id' => null,
            'parsed' => [
                'type' => 'expense',
                'amount' => 20_000,
                'occurred_on' => now()->toDateString(),
                'account_id' => null,
                'to_account_id' => null,
                'category_id' => null,
                'note' => 'kopi',
                'merchant' => null,
                'items' => [],
                'confidence' => 85,
                'candidate_category_ids' => [],
            ],
            'confidence' => 85,
            'state' => null,
            'status' => DraftStatus::Pending,
            'transaction_id' => null,
            'channel_message_ref' => null,
            'expires_at' => now()->addHours(24),
            'confirmed_at' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => [
            'status' => DraftStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => DraftStatus::Expired,
            'expires_at' => now()->subHour(),
        ]);
    }
}
