<?php

namespace App\Actions\Categories;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class MergeCategory
{
    /**
     * Move all transactions from source category to target category and delete source.
     *
     * @throws ValidationException
     */
    public function handle(Category $source, Category $target): void
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'target_category_id' => 'Kategori tujuan harus berbeda dari kategori asal.',
            ]);
        }

        if ($source->type !== $target->type || $source->workspace_id !== $target->workspace_id) {
            throw ValidationException::withMessages([
                'target_category_id' => 'Kategori tujuan harus bertipe sama.',
            ]);
        }

        if ($source->is_system) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat digabung.',
            ]);
        }

        DB::transaction(function () use ($source, $target): void {
            if (Schema::hasTable('transactions')) {
                DB::table('transactions')
                    ->where('workspace_id', $source->workspace_id)
                    ->where('category_id', $source->id)
                    ->update(['category_id' => $target->id]);
            }

            $source->delete();
        });
    }
}
