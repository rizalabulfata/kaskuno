<?php

namespace App\Actions\Categories;

use App\Models\Category;
use Illuminate\Support\Carbon;

final class ArchiveCategory
{
    public function handle(Category $category, bool $archive = true): Category
    {
        $category->archived_at = $archive ? Carbon::now() : null;
        $category->save();

        return $category;
    }
}
