<?php

namespace Database\Factories;

use App\Enums\ChannelProvider;
use App\Models\ChannelIdentity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelIdentity>
 */
class ChannelIdentityFactory extends Factory
{
    protected $model = ChannelIdentity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => ChannelProvider::Telegram,
            'external_id' => (string) fake()->unique()->numerify('##########'),
            'external_username' => fake()->userName(),
            'default_workspace_id' => null,
            'account_id' => null,
            'locale' => 'id',
            'auto_save_threshold' => null,
            'retention_days' => 30,
            'verified_at' => now(),
            'last_seen_at' => now(),
        ];
    }

    public function whatsapp(): static
    {
        return $this->state(fn (): array => [
            'provider' => ChannelProvider::Whatsapp,
            'external_id' => '62812'.fake()->unique()->numerify('########'),
        ]);
    }
}
