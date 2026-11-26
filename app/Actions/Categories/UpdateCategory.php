<?php

namespace App\Actions\Categories;

use App\Models\Category;

final class UpdateCategory
{
    /**
     * @param  array{
     *     name?: string,
     *     icon?: string,
     *     color?: string,
     *     sort_order?: int,
     * }  $data
     */
    public function handle(Category $category, array $data): Category
    {
        $category->fill($data);
        $category->save();

        return $category;
    }
}
