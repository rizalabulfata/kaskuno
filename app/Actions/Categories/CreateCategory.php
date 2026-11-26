<?php

namespace App\Actions\Categories;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;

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
    public function handle(User $user, array $data): Category
    {
        return Category::query()->create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'icon' => $data['icon'] ?? 'tag',
            'color' => $data['color'] ?? '#2F7F79',
            'is_system' => false,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
    }
}
