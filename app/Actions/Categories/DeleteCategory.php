<?php

namespace App\Actions\Categories;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class DeleteCategory
{
    /**
     * @throws ValidationException
     */
    public function handle(Category $category): void
    {
        if ($category->is_system) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat dihapus.',
            ]);
        }

        $hasTransactions = Schema::hasTable('transactions') && DB::table('transactions')
            ->where('workspace_id', $category->workspace_id)
            ->where('category_id', $category->id)
            ->exists();

        if ($hasTransactions) {
            throw ValidationException::withMessages([
                'category' => 'Kategori yang sudah dipakai transaksi tidak dapat dihapus. Arsipkan atau pindahkan transaksinya terlebih dahulu.',
            ]);
        }

        $category->delete();
    }
}
