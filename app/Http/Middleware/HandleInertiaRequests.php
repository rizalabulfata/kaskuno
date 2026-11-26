<?php

namespace App\Http\Middleware;

use App\Models\Account;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'translations' => [
                'app' => trans('app'),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
            'quickAdd' => function () use ($request): array {
                $user = $request->user();
                if ($user === null || ! Schema::hasTable('accounts') || ! Schema::hasTable('categories')) {
                    return ['accounts' => [], 'categories' => []];
                }

                return [
                    'accounts' => Account::query()
                        ->where('user_id', $user->id)
                        ->active()
                        ->orderBy('sort_order')
                        ->get(['id', 'name', 'balance']),
                    'categories' => Category::query()
                        ->where('user_id', $user->id)
                        ->where('is_system', false)
                        ->active()
                        ->orderBy('sort_order')
                        ->get(['id', 'name', 'type', 'color']),
                ];
            },
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
