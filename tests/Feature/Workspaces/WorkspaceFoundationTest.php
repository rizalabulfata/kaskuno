<?php

namespace Tests\Feature\Workspaces;

use App\Enums\CategoryType;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Policies\WorkspacePolicy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class WorkspaceFoundationTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_registering_user_auto_creates_personal_workspace_and_owner_membership(): void
    {
        $user = User::factory()->create();

        $personal = $user->personalWorkspace();
        $this->assertNotNull($personal);
        $this->assertSame(WorkspaceType::Personal, $personal->type);
        $this->assertSame($personal->id, $user->current_workspace_id);

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $personal->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner->value,
        ]);
    }

    public function test_duplicate_workspace_membership_is_rejected_by_database(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);

        $this->expectException(QueryException::class);

        WorkspaceMember::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Member,
            'joined_at' => now(),
        ]);
    }

    public function test_backfill_command_is_idempotent_and_populates_null_workspace_rows(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Account::factory()->for($userA)->create();
        Account::factory()->for($userB)->create();
        Category::factory()->for($userA)->create(['type' => CategoryType::Expense]);

        $this->artisan('workspaces:backfill')->assertSuccessful();
        $this->artisan('workspaces:backfill')->assertSuccessful();

        $this->assertSame(2, Workspace::query()->where('type', WorkspaceType::Personal->value)->count());
        $this->assertSame(0, DB::table('accounts')->whereNull('workspace_id')->count());
        $this->assertSame(0, DB::table('categories')->whereNull('workspace_id')->count());
    }

    public function test_deleting_a_member_user_preserves_shared_workspace_rows_with_null_user_id(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $this->memberOf($shared, $member, WorkspaceRole::Member);

        $account = Account::factory()->for($owner)->forWorkspace($shared)->create();
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Expense]);
        $transaction = Transaction::factory()
            ->for($member)
            ->for($account)
            ->for($category)
            ->forWorkspace($shared)
            ->create();

        $member->delete();

        $freshTx = $transaction->fresh();
        $this->assertNotNull($freshTx);
        $this->assertNull($freshTx->user_id);
        $this->assertSame($shared->id, $freshTx->workspace_id);
    }

    public function test_middleware_falls_back_to_personal_workspace_if_membership_removed_and_shares_props(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $membership = $this->memberOf($shared, $member, WorkspaceRole::Member);

        $member->forceFill(['current_workspace_id' => $shared->id])->saveQuietly();

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('workspace.id', $shared->id)
                ->where('workspace.role', WorkspaceRole::Member->value)
                ->has('workspaces', 2)
            );

        $membership->delete();

        $personal = $member->personalWorkspace();
        $this->assertNotNull($personal);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('workspace.id', $personal->id)
                ->where('workspace.role', WorkspaceRole::Owner->value)
            );

        $this->assertSame($personal->id, $member->fresh()?->current_workspace_id);
    }

    public function test_guest_requests_share_null_workspace_and_empty_workspaces(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('workspace', null)
                ->where('workspaces', [])
            );
    }

    public function test_workspace_policy_guards_role_changes_removals_and_personal_workspace(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $this->memberOf($shared, $admin, WorkspaceRole::Admin);
        $this->memberOf($shared, $member, WorkspaceRole::Member);

        $policy = new WorkspacePolicy;
        $personal = $this->workspaceFor($owner);

        $this->assertFalse($policy->delete($owner, $personal));
        $this->assertFalse($policy->archive($owner, $personal));
        $this->assertFalse($policy->invite($owner, $personal));

        $this->assertTrue($policy->delete($owner, $shared));
        $this->assertFalse($policy->delete($admin, $shared));
        $this->assertTrue($policy->invite($admin, $shared));
        $this->assertFalse($policy->invite($member, $shared));

        $this->assertTrue($policy->canChangeMemberRole($admin, $shared, WorkspaceRole::Member, WorkspaceRole::Viewer));
        $this->assertFalse($policy->canChangeMemberRole($admin, $shared, WorkspaceRole::Member, WorkspaceRole::Admin));
        $this->assertFalse($policy->canChangeMemberRole($owner, $shared, WorkspaceRole::Admin, WorkspaceRole::Owner));

        $this->assertTrue($policy->canRemoveMember($admin, $shared, WorkspaceRole::Viewer));
        $this->assertFalse($policy->canRemoveMember($admin, $shared, WorkspaceRole::Admin));
        $this->assertFalse($policy->canRemoveMember($owner, $shared, WorkspaceRole::Owner));
    }
}
