<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\WorkspaceRole;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_user_can_create_and_list_accounts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('accounts.store'), [
                'name' => 'Dompet Tunai',
                'type' => AccountType::Cash->value,
                'initial_balance' => 250_000,
                'include_in_total' => true,
            ])
            ->assertRedirect();

        $account = Account::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($account);
        $this->assertSame('Dompet Tunai', $account->name);
        $this->assertSame(250_000, $account->balance);

        $this->actingAs($user)
            ->get(route('accounts.index'))
            ->assertOk();
    }

    public function test_updating_initial_balance_adjusts_cached_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create([
            'initial_balance' => 100_000,
            'balance' => 150_000,
        ]);

        $this->actingAs($user)
            ->put(route('accounts.update', $account), [
                'initial_balance' => 200_000,
            ])
            ->assertRedirect();

        $account->refresh();
        $this->assertSame(200_000, $account->initial_balance);
        $this->assertSame(250_000, $account->balance);
    }

    public function test_user_can_archive_restore_and_delete_unused_account(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('accounts.archive', $account))
            ->assertRedirect();

        $this->assertNotNull($account->fresh()?->archived_at);

        $this->actingAs($user)
            ->post(route('accounts.archive', $account), ['restore' => true])
            ->assertRedirect();

        $this->assertNull($account->fresh()?->archived_at);

        $this->actingAs($user)
            ->delete(route('accounts.destroy', $account))
            ->assertRedirect();

        $this->assertDatabaseMissing('accounts', ['id' => $account->id]);
    }

    public function test_user_cannot_modify_another_users_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($owner)->create();

        $this->actingAs($other)
            ->put(route('accounts.update', $account), ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('accounts.archive', $account))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('accounts.destroy', $account))
            ->assertForbidden();
    }

    public function test_reconcile_command_fixes_mismatched_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create([
            'initial_balance' => 100_000,
            'balance' => 999_999,
        ]);

        $this->artisan('accounts:reconcile', ['--user' => $user->id])
            ->assertSuccessful();

        $this->assertSame(100_000, $account->fresh()?->balance);
    }

    public function test_workspace_roles_and_reconcile_by_workspace_option(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $workspace = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($workspace, $owner, WorkspaceRole::Owner);

        $account = Account::factory()->for($owner)->forWorkspace($workspace)->create([
            'initial_balance' => 100_000,
            'balance' => 50_000,
        ]);

        $this->actingAsMember($workspace, $member, WorkspaceRole::Member)
            ->post(route('accounts.store'), [
                'name' => 'Kas Anggota',
                'type' => AccountType::Cash->value,
            ])
            ->assertForbidden();

        $this->actingAsMember($workspace, $member, WorkspaceRole::Member)
            ->put(route('accounts.update', $account), ['name' => 'Nope'])
            ->assertForbidden();

        $this->actingAsMember($workspace, $admin, WorkspaceRole::Admin)
            ->post(route('accounts.store'), [
                'name' => 'Kas Admin',
                'type' => AccountType::Cash->value,
                'initial_balance' => 10_000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accounts', [
            'workspace_id' => $workspace->id,
            'name' => 'Kas Admin',
        ]);

        $this->artisan('accounts:reconcile', ['--workspace' => $workspace->id])
            ->assertSuccessful();

        $this->assertSame(100_000, $account->fresh()?->balance);
    }
}
