<?php

namespace Tests\Feature\Workspaces;

use App\Actions\Activity\LogActivity;
use App\Actions\Workspaces\AcceptInvitation;
use App\Actions\Workspaces\CreateInvitation;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Queries\WorkspaceMemberSummaryQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class WorkspaceManagementTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_user_can_create_workspaces_with_templates_update_archive_and_delete(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('workspaces.store'), [
                'name' => 'Badminton Jumat',
                'type' => WorkspaceType::Group->value,
            ])
            ->assertRedirect(route('dashboard'));

        $group = Workspace::query()->where('name', 'Badminton Jumat')->firstOrFail();
        $this->assertSame(WorkspaceType::Group, $group->type);
        $this->assertSame($group->id, $owner->fresh()?->current_workspace_id);
        $this->assertDatabaseHas('categories', [
            'workspace_id' => $group->id,
            'name' => 'Sewa Lapangan',
            'type' => CategoryType::Expense->value,
        ]);
        $this->assertDatabaseHas('categories', [
            'workspace_id' => $group->id,
            'name' => 'Iuran Anggota',
            'type' => CategoryType::Income->value,
        ]);
        $this->assertDatabaseHas('accounts', [
            'workspace_id' => $group->id,
            'name' => 'Kas Bersama',
        ]);

        // Update settings
        $this->actingAs($owner)
            ->put(route('workspaces.update', $group), [
                'name' => 'Badminton Sabtu',
                'period_start_day' => 10,
            ])
            ->assertRedirect();

        $this->assertSame('Badminton Sabtu', $group->fresh()?->name);
        $this->assertSame(10, $group->fresh()?->period_start_day);

        // Archive & restore
        $this->actingAs($owner)
            ->post(route('workspaces.archive', $group))
            ->assertRedirect();
        $this->assertNotNull($group->fresh()?->archived_at);

        $this->actingAs($owner)
            ->post(route('workspaces.archive', $group), ['restore' => true])
            ->assertRedirect();
        $this->assertNull($group->fresh()?->archived_at);

        // Delete requires exact name
        $this->actingAs($owner)
            ->delete(route('workspaces.destroy', $group), ['confirm_name' => 'Salah'])
            ->assertSessionHasErrors('confirm_name');

        $this->actingAs($owner)
            ->delete(route('workspaces.destroy', $group), ['confirm_name' => 'Badminton Sabtu'])
            ->assertRedirect(route('workspaces.index'));

        $this->assertDatabaseMissing('workspaces', ['id' => $group->id]);

        // Personal workspace cannot be deleted or archived
        $personal = $this->workspaceFor($owner);
        $this->actingAs($owner)
            ->delete(route('workspaces.destroy', $personal), ['confirm_name' => 'Pribadi'])
            ->assertForbidden();
        $this->actingAs($owner)
            ->post(route('workspaces.archive', $personal))
            ->assertForbidden();
    }

    public function test_workspace_creation_respects_max_per_user_limit(): void
    {
        config(['workspaces.max_per_user' => 2]);
        $user = User::factory()->create();

        // User already has 1 personal workspace. Creating a 2nd succeeds.
        $this->actingAs($user)->post(route('workspaces.store'), [
            'name' => 'Kedua',
            'type' => WorkspaceType::Family->value,
        ])->assertRedirect();

        // 3rd is rejected.
        $this->actingAs($user)->post(route('workspaces.store'), [
            'name' => 'Ketiga',
            'type' => WorkspaceType::Other->value,
        ])->assertSessionHasErrors('name');
    }

    public function test_switch_workspace_updates_current_workspace_and_blocks_non_members(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $family = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($family, $owner, WorkspaceRole::Owner);

        $this->actingAs($owner)
            ->post(route('workspaces.switch', $family))
            ->assertRedirect(route('dashboard'));

        $this->assertSame($family->id, $owner->fresh()?->current_workspace_id);

        $this->actingAs($outsider)
            ->post(route('workspaces.switch', $family))
            ->assertForbidden();
    }

    public function test_members_role_change_removal_leave_and_transfer_ownership(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $adminMembership = $this->memberOf($shared, $admin, WorkspaceRole::Admin);
        $memberMembership = $this->memberOf($shared, $member, WorkspaceRole::Member);

        // Admin can demote member -> viewer, but cannot promote to admin
        $this->actingAs($admin)
            ->put(route('workspaces.members.update', [$shared, $memberMembership]), ['role' => WorkspaceRole::Viewer->value])
            ->assertRedirect();
        $this->assertSame(WorkspaceRole::Viewer, $memberMembership->fresh()?->role);

        $this->actingAs($admin)
            ->put(route('workspaces.members.update', [$shared, $memberMembership]), ['role' => WorkspaceRole::Admin->value])
            ->assertSessionHasErrors('role');

        // Owner cannot leave before transferring ownership
        $this->actingAs($owner)
            ->post(route('workspaces.leave', $shared))
            ->assertSessionHasErrors('workspace');

        // Transfer ownership to admin
        $this->actingAs($owner)
            ->post(route('workspaces.transfer', $shared), ['member_id' => $adminMembership->id])
            ->assertRedirect();

        $this->assertSame($admin->id, $shared->fresh()?->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $adminMembership->fresh()?->role);

        // Previous owner (now admin) can leave
        $this->actingAs($owner)
            ->post(route('workspaces.leave', $shared))
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('workspace_members', [
            'workspace_id' => $shared->id,
            'user_id' => $owner->id,
        ]);

        // New owner removes member
        $this->actingAs($admin)
            ->delete(route('workspaces.members.destroy', [$shared, $memberMembership]))
            ->assertRedirect();
        $this->assertDatabaseMissing('workspace_members', ['id' => $memberMembership->id]);
    }

    public function test_invitation_lifecycle_hashes_tokens_enforces_guards_and_allows_guest_register_join(): void
    {
        $owner = User::factory()->create();
        $shared = Workspace::factory()->group()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        // Create invitation via HTTP
        $response = $this->actingAs($owner)
            ->post(route('workspaces.invitations.store', $shared), [
                'role' => WorkspaceRole::Member->value,
                'max_uses' => 2,
            ]);
        $response->assertRedirect();

        /** @var string $inviteLink */
        $inviteLink = session('invite_link');
        $this->assertNotEmpty($inviteLink);
        $token = basename($inviteLink);

        // Plaintext token is never stored in DB
        $invitation = WorkspaceInvitation::query()->where('workspace_id', $shared->id)->firstOrFail();
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);

        // Guest visits join page, then registers, then accepts
        auth()->logout();
        $this->get(route('workspaces.join.show', $token))->assertOk();
        $this->assertSame($token, session('pending_invite_token'));

        $this->post('/register', [
            'name' => 'Teman Baru',
            'email' => 'teman@example.com',
            'password' => 'Password123!@#',
            'password_confirmation' => 'Password123!@#',
        ])->assertRedirect(route('workspaces.join.show', $token, false));

        $newUser = User::query()->where('email', 'teman@example.com')->firstOrFail();
        $newUser->markEmailAsVerified();

        $this->actingAs($newUser)
            ->post(route('workspaces.join.accept', $token))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $shared->id,
            'user_id' => $newUser->id,
            'role' => WorkspaceRole::Member->value,
        ]);
        $this->assertSame($shared->id, $newUser->fresh()?->current_workspace_id);
        $this->assertSame(1, $invitation->fresh()?->used_count);

        // Personal workspace refuses invitations
        $personal = $this->workspaceFor($owner);
        $this->actingAs($owner)
            ->post(route('workspaces.invitations.store', $personal), ['role' => WorkspaceRole::Member->value])
            ->assertForbidden();
    }

    public function test_invitation_failure_paths_and_rate_limiting(): void
    {
        $owner = User::factory()->create();
        $joiner = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);

        $accept = app(AcceptInvitation::class);
        $create = app(CreateInvitation::class);

        // Expired
        $expired = $create->handle($owner, $shared, ['role' => WorkspaceRole::Member]);
        $expired['invitation']->update(['expires_at' => now()->subDay()]);
        try {
            $accept->handle($joiner, $expired['token']);
            $this->fail('Expected ValidationException for expired invite.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('token', $e->errors());
        }

        // Revoked
        $revoked = $create->handle($owner, $shared, ['role' => WorkspaceRole::Member]);
        $revoked['invitation']->update(['revoked_at' => now()]);
        try {
            $accept->handle($joiner, $revoked['token']);
            $this->fail('Expected ValidationException for revoked invite.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('token', $e->errors());
        }

        // Exhausted
        $exhausted = $create->handle($owner, $shared, ['role' => WorkspaceRole::Member, 'max_uses' => 1]);
        $exhausted['invitation']->update(['used_count' => 1]);
        try {
            $accept->handle($joiner, $exhausted['token']);
            $this->fail('Expected ValidationException for exhausted invite.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('token', $e->errors());
        }

        // Rate limit (10/min/IP)
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('workspaces.join.show', 'nonexistent-token'));
        }
        $this->get(route('workspaces.join.show', 'nonexistent-token'))->assertStatus(429);
    }

    public function test_activity_logging_prune_and_member_summary_totals(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $this->memberOf($shared, $member, WorkspaceRole::Member);

        $account = Account::factory()->for($owner)->forWorkspace($shared)->create(['initial_balance' => 1_000_000, 'balance' => 1_000_000]);
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Expense]);

        $this->actingAsMember($shared, $owner, WorkspaceRole::Owner)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 100_000,
                'occurred_on' => now()->toDateString(),
            ])->assertRedirect();

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => 50_000,
                'occurred_on' => now()->toDateString(),
            ])->assertRedirect();

        $this->assertGreaterThanOrEqual(2, ActivityLog::query()->inWorkspace($shared)->count());

        $summary = app(WorkspaceMemberSummaryQuery::class)->forWorkspace($shared);
        $this->assertSame(150_000, array_sum(array_column($summary, 'expense')));

        // Prune old logs
        ActivityLog::query()->create([
            'workspace_id' => $shared->id,
            'user_id' => $owner->id,
            'event' => 'workspace.updated',
            'created_at' => now()->subDays(181),
        ]);

        $this->artisan('activity:prune')->assertSuccessful();
        $this->assertSame(0, ActivityLog::query()->where('created_at', '<', now()->subDays(180))->count());

        // Logging failure never throws
        app(LogActivity::class)->handle(999_999, $owner, 'workspace.updated');
        $this->assertTrue(true);
    }

    public function test_account_deletion_blocks_when_owning_shared_workspace_and_preserves_other_workspace_rows(): void
    {
        $owner = User::factory()->create(['password' => bcrypt('password')]);
        $member = User::factory()->create(['password' => bcrypt('password')]);
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $this->memberOf($shared, $member, WorkspaceRole::Member);

        // Owner of a 2-member workspace cannot delete account
        $this->actingAs($owner)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrors('password');
        $this->assertNotNull($owner->fresh());

        // Member records a transaction in shared workspace, then deletes their account
        $account = Account::factory()->for($owner)->forWorkspace($shared)->create();
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Expense]);
        $tx = Transaction::factory()->for($member)->for($account)->for($category)->forWorkspace($shared)->create();

        $this->actingAs($member)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertNull($member->fresh());
        $this->assertNull($tx->fresh()?->user_id);
        $this->assertSame($shared->id, $tx->fresh()?->workspace_id);
    }
}
