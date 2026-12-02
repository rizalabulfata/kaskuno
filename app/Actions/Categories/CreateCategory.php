<?php

namespace App\Actions\Categories;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;

final class CreateCategory
{
    /**
     * @param  array{
     *     name: string,
     *     type: CategoryType|string,
     *     icon?: string,
     *     color?: string,
     *     sort_order?: int,
     * }  $data
     */
    public function handle(User $actor, Workspace $workspace, array $data): Category
    {
        return Category::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $actor->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'icon' => $data['icon'] ?? 'tag',
            'color' => $data['color'] ?? '#2F7F79',
            'is_system' => false,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
    }
}
