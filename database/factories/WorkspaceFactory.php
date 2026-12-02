<?php

namespace Database\Factories;

use App\Enums\WorkspaceType;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    protected $model = Workspace::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'type' => WorkspaceType::Family,
            'icon' => 'users',
            'color' => '#2F7F79',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'period_start_day' => 1,
            'owner_id' => User::factory(),
            'starts_on' => null,
            'ends_on' => null,
            'archived_at' => null,
        ];
    }

    public function personal(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Pribadi',
            'type' => WorkspaceType::Personal,
            'icon' => 'user',
        ]);
    }

    public function family(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Keluarga',
            'type' => WorkspaceType::Family,
            'icon' => 'users',
        ]);
    }

    public function group(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Grup',
            'type' => WorkspaceType::Group,
            'icon' => 'users',
        ]);
    }

    public function event(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Acara',
            'type' => WorkspaceType::Event,
            'icon' => 'calendar',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(14)->toDateString(),
        ]);
    }
}
