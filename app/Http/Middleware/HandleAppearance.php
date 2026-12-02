<?php

namespace App\Http\Middleware;

use App\Enums\ThemeId;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appearance = $request->cookie('appearance') ?? 'system';
        $cookieTheme = $request->cookie('theme');
        $userTheme = $request->user()?->theme;

        $resolvedCookieTheme = is_string($cookieTheme) ? ThemeId::tryFrom($cookieTheme) : null;
        $theme = ($resolvedCookieTheme ?? $userTheme ?? ThemeId::Vintage)->value;

        $metaColors = [
            ThemeId::Vintage->value => ['light' => '#F4E9D0', 'dark' => '#14110D'],
            ThemeId::Ledger->value => ['light' => '#F6F7F9', 'dark' => '#0B1220'],
            ThemeId::Phosphor->value => ['light' => '#EEF5E6', 'dark' => '#050A06'],
            ThemeId::Desktop95->value => ['light' => '#C0C0C0', 'dark' => '#1E1E2A'],
            ThemeId::Graphite->value => ['light' => '#F1F5F9', 'dark' => '#0F172A'],
            ThemeId::Synthwave->value => ['light' => '#FAF5FF', 'dark' => '#160D28'],
            ThemeId::Riso->value => ['light' => '#FFF7ED', 'dark' => '#1C1917'],
            ThemeId::Midcentury->value => ['light' => '#FBF8F1', 'dark' => '#18181B'],
        ];

        $mode = $appearance === 'dark' ? 'dark' : 'light';

        View::share('appearance', $appearance);
        View::share('theme', $theme);
        View::share('metaThemeColor', $metaColors[$theme][$mode]);

        return $next($request);
    }
}
