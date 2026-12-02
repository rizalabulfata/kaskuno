<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    protected $model = Attachment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'disk' => 'local',
            'path' => 'private/receipts/1/'.fake()->uuid().'.jpg',
            'thumb_path' => null,
            'mime' => 'image/jpeg',
            'size' => 12_345,
            'sha256' => hash('sha256', fake()->uuid()),
            'width' => 800,
            'height' => 1200,
            'expires_at' => now()->addDays(30),
        ];
    }
}
