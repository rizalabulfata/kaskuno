<?php

namespace Tests\Feature;

use App\Actions\Categories\SeedDefaultCategories;
use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_default_categories_creates_indonesian_categories_idempotently(): void
    {
        $user = User::factory()->create();
        $seeder = new SeedDefaultCategories;

        $seeder->handle($user);
        $countFirst = Category::query()->where('user_id', $user->id)->count();

        $seeder->handle($user);
        $countSecond = Category::query()->where('user_id', $user->id)->count();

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
}
