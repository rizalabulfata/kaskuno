<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\RecurringFrequency;
use App\Enums\RetroEffects;
use App\Enums\TransactionType;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class OnboardingAndReportsTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_onboarding_creates_first_account_and_seeds_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('onboarding.store'), [
                'account_name' => 'Dompet Utama',
                'account_type' => AccountType::Cash->value,
                'initial_balance' => 150_000,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()?->onboarded_at);
        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Dompet Utama',
            'balance' => 150_000,
        ]);
        $this->assertGreaterThan(10, Category::query()->where('user_id', $user->id)->count());
    }

    public function test_preferences_update_and_json_export(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('preferences.update'), [
                'period_start_day' => 25,
                'retro_effects' => RetroEffects::Full->value,
                'hide_balance' => true,
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame(25, $user->period_start_day);
        $this->assertSame(RetroEffects::Full, $user->retro_effects);
        $this->assertTrue($user->hide_balance);

        $this->actingAs($user)
            ->get(route('settings.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_reports_page_and_csv_export(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['balance' => 500_000]);
        $category = Category::factory()->for($user)->create(['type' => CategoryType::Expense]);

        Transaction::factory()->for($user)->for($account)->for($category)->create([
            'type' => TransactionType::Expense,
            'amount' => 75_000,
            'occurred_on' => now($user->timezone)->toDateString(),
        ]);

        $this->actingAs($user)->get(route('reports.index'))->assertOk();
        $this->actingAs($user)->get(route('reports.export'))->assertOk();
    }

    public function test_recurring_rule_executes_idempotently(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $category = Category::factory()->for($user)->create(['type' => CategoryType::Income]);
        $today = now($user->timezone)->toDateString();

        RecurringRule::query()->create([
            'workspace_id' => $user->current_workspace_id,
            'user_id' => $user->id,
            'type' => TransactionType::Income,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 500_000,
            'frequency' => RecurringFrequency::Monthly,
            'interval' => 1,
            'starts_on' => $today,
            'next_run_on' => $today,
            'auto_post' => true,
            'is_active' => true,
        ]);

        $this->artisan('recurring:run')->assertSuccessful();
        $this->artisan('recurring:run')->assertSuccessful();

        $this->assertSame(1, Transaction::query()->where('user_id', $user->id)->count());
        $this->assertSame(600_000, $account->fresh()?->balance);
    }

    public function test_recurring_rule_falls_back_to_workspace_owner_when_creator_deleted(): void
    {
        $owner = User::factory()->create();
        $creator = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $this->memberOf($shared, $creator, WorkspaceRole::Admin);

        $account = Account::factory()->for($owner)->forWorkspace($shared)->create(['initial_balance' => 100_000, 'balance' => 100_000]);
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Income]);
        $today = now($shared->timezone)->toDateString();

        $rule = RecurringRule::query()->create([
            'workspace_id' => $shared->id,
            'user_id' => $creator->id,
            'type' => TransactionType::Income,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 250_000,
            'frequency' => RecurringFrequency::Monthly,
            'interval' => 1,
            'starts_on' => $today,
            'next_run_on' => $today,
            'auto_post' => true,
            'is_active' => true,
        ]);

        $creator->delete();
        $this->assertNull($rule->fresh()?->user_id);

        $this->artisan('recurring:run')->assertSuccessful();

        $this->assertSame(350_000, $account->fresh()?->balance);
        $this->assertSame($owner->id, Transaction::query()->inWorkspace($shared)->where('recurring_rule_id', $rule->id)->first()?->user_id);
    }

    public function test_settings_export_denies_members_and_viewers_and_allows_admin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $viewer = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->get(route('settings.export'))
            ->assertForbidden();

        $this->actingAsMember($shared, $viewer, WorkspaceRole::Viewer)
            ->get(route('settings.export'))
            ->assertForbidden();

        $this->actingAsMember($shared, $admin, WorkspaceRole::Admin)
            ->get(route('settings.export'))
            ->assertOk();
    }
}
