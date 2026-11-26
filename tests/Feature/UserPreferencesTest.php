<?php

namespace Tests\Feature;

use App\Enums\RetroEffects;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_receives_kaskuno_default_preferences(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertNotNull($user);
        $this->assertSame('Asia/Jakarta', $user->timezone);
        $this->assertSame(1, $user->period_start_day);
        $this->assertSame(RetroEffects::Light, $user->retro_effects);
        $this->assertFalse($user->hide_balance);
        $this->assertNull($user->onboarded_at);
    }

    public function test_authenticated_request_binds_user_timezone(): void
    {
        $user = User::factory()->create([
            'timezone' => 'Asia/Makassar',
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame('Asia/Makassar', app('user.timezone'));
    }
}
