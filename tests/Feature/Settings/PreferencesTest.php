<?php

namespace Tests\Feature\Settings;

use App\Enums\RetroEffects;
use App\Enums\ThemeId;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_update_persists_retro_effects_and_hide_balance(): void
    {
        $user = User::factory()->create([
            'retro_effects' => RetroEffects::Light,
            'hide_balance' => false,
        ]);

        $this->actingAs($user)
            ->put(route('preferences.update'), [
                'retro_effects' => RetroEffects::Full->value,
                'hide_balance' => true,
            ])
            ->assertRedirect();

        $fresh = $user->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(RetroEffects::Full, $fresh->retro_effects);
        $this->assertTrue($fresh->hide_balance);
    }

    public function test_preferences_update_rejects_invalid_retro_effects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('preferences.update'), [
                'retro_effects' => 'neon-invalid',
            ])
            ->assertSessionHasErrors('retro_effects');
    }

    public function test_preferences_update_persists_valid_theme_and_rejects_invalid_theme(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('preferences.update'), [
                'theme' => ThemeId::Ledger->value,
            ])
            ->assertRedirect();

        $this->assertSame(ThemeId::Ledger, $user->fresh()?->theme);

        $this->actingAs($user)
            ->put(route('preferences.update'), [
                'theme' => 'nonexistent-theme',
            ])
            ->assertSessionHasErrors('theme');
    }

    public function test_ssr_blade_renders_saved_theme_attribute(): void
    {
        $user = User::factory()->create(['theme' => ThemeId::Phosphor]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('data-theme="phosphor"', false);
    }
}
