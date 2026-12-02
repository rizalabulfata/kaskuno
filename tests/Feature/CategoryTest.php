<?php

namespace Tests\Feature;

use App\Actions\Categories\MergeCategory;
use App\Actions\Categories\SeedDefaultCategories;
use App\Enums\CategoryType;
use App\Enums\WorkspaceRole;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use CreatesWorkspaces, RefreshDatabase;

    public function test_seed_default_categories_creates_indonesian_categories_idempotently(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $seeder = new SeedDefaultCategories;

        $seeder->handle($workspace, $user);
        $countFirst = Category::query()->inWorkspace($workspace)->count();

        $seeder->handle($workspace, $user);
        $countSecond = Category::query()->inWorkspace($workspace)->count();

        $this->assertGreaterThan(15, $countFirst);
        $this->assertSame($countFirst, $countSecond);
    }

    public function test_user_can_create_update_archive_and_delete_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Ngopi',
                'type' => CategoryType::Expense->value,
                'color' => '#B8442F',
            ])
            ->assertRedirect();

        $category = Category::query()->where('user_id', $user->id)->where('name', 'Ngopi')->firstOrFail();

        $this->actingAs($user)
            ->put(route('categories.update', $category), ['name' => 'Kopi & Snack'])
            ->assertRedirect();

        $this->assertSame('Kopi & Snack', $category->fresh()?->name);

        $this->actingAs($user)
            ->post(route('categories.archive', $category))
            ->assertRedirect();

        $this->assertNotNull($category->fresh()?->archived_at);

        $this->actingAs($user)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_user_can_merge_categories(): void
    {
        $user = User::factory()->create();
        $source = Category::factory()->for($user)->create(['type' => CategoryType::Expense, 'name' => 'Jajan']);
        $target = Category::factory()->for($user)->create(['type' => CategoryType::Expense, 'name' => 'Makan']);

        $this->actingAs($user)
            ->post(route('categories.merge', $source), ['target_category_id' => $target->id])
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $source->id]);
        $this->assertDatabaseHas('categories', ['id' => $target->id]);
    }

    public function test_user_cannot_modify_other_users_or_system_category(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->for($owner)->create();
        $system = Category::factory()->for($owner)->create(['is_system' => true]);

        $this->actingAs($other)
            ->put(route('categories.update', $category), ['name' => 'Nope'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('categories.destroy', $system))
            ->assertForbidden();
    }

    public function test_two_workspaces_can_share_category_names_and_cross_workspace_merge_is_rejected(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $wsA = $this->workspaceFor($userA);
        $wsB = $this->workspaceFor($userB);

        $this->actingAs($userA)
            ->post(route('categories.store'), [
                'name' => 'Makan & Minum',
                'type' => CategoryType::Expense->value,
            ])
            ->assertRedirect();

        $this->actingAs($userB)
            ->post(route('categories.store'), [
                'name' => 'Makan & Minum',
                'type' => CategoryType::Expense->value,
            ])
            ->assertRedirect();

        $catA = Category::query()->inWorkspace($wsA)->where('name', 'Makan & Minum')->firstOrFail();
        $catB = Category::query()->inWorkspace($wsB)->where('name', 'Makan & Minum')->firstOrFail();

        $this->actingAs($userA)
            ->post(route('categories.merge', $catA), ['target_category_id' => $catB->id])
            ->assertSessionHasErrors('target_category_id');

        $this->expectException(ValidationException::class);
        app(MergeCategory::class)->handle($catA, $catB);
    }

    public function test_member_cannot_create_or_modify_categories_in_shared_workspace(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $shared = Workspace::factory()->family()->for($owner, 'owner')->create();
        $this->memberOf($shared, $owner, WorkspaceRole::Owner);
        $category = Category::factory()->for($owner)->forWorkspace($shared)->create(['type' => CategoryType::Expense]);

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->post(route('categories.store'), [
                'name' => 'Baru',
                'type' => CategoryType::Expense->value,
            ])
            ->assertForbidden();

        $this->actingAsMember($shared, $member, WorkspaceRole::Member)
            ->put(route('categories.update', $category), ['name' => 'Ubah'])
            ->assertForbidden();
    }
}
