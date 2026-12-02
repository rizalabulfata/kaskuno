<?php

namespace App\Http\Controllers;

use App\Actions\Categories\ArchiveCategory;
use App\Actions\Categories\CreateCategory;
use App\Actions\Categories\DeleteCategory;
use App\Actions\Categories\MergeCategory;
use App\Actions\Categories\UpdateCategory;
use App\Http\Requests\Categories\MergeCategoryRequest;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Category::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        $categories = Category::query()
            ->inWorkspace($workspace)
            ->where('is_system', false)
            ->orderByRaw('CASE WHEN archived_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'type_label' => $category->type->label(),
                'icon' => $category->icon,
                'color' => $category->color,
                'sort_order' => $category->sort_order,
                'archived_at' => $category->archived_at?->toIso8601String(),
            ]);

        return Inertia::render('categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(StoreCategoryRequest $request, CreateCategory $action): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);

        /** @var array{name: string, type: string, icon?: string, color?: string, sort_order?: int} $validated */
        $validated = $request->validated();
        $action->handle($user, $workspace, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil ditambahkan.',
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $action): RedirectResponse
    {
        Gate::authorize('update', $category);

        /** @var array{name?: string, icon?: string, color?: string, sort_order?: int} $validated */
        $validated = $request->validated();
        $action->handle($category, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil diperbarui.',
        ]);
    }

    public function archive(Request $request, Category $category, ArchiveCategory $action): RedirectResponse
    {
        Gate::authorize('update', $category);

        $restore = $request->boolean('restore');
        $action->handle($category, ! $restore);

        return back()->with('toast', [
            'type' => 'info',
            'message' => $restore ? 'Kategori diaktifkan kembali.' : 'Kategori diarsipkan.',
        ]);
    }

    public function merge(MergeCategoryRequest $request, Category $category, MergeCategory $action): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $workspace = Workspace::current();
        abort_unless($workspace !== null, 403);

        /** @var Category $target */
        $target = Category::query()
            ->inWorkspace($workspace)
            ->findOrFail($request->integer('target_category_id'));
        $action->handle($category, $target);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil digabung.',
        ]);
    }

    public function destroy(Category $category, DeleteCategory $action): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $action->handle($category);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Kategori dihapus.',
        ]);
    }
}
