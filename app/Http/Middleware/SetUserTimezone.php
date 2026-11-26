<?php

namespace App\Http\Middleware;

use Closure;
use DateTimeZone;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetUserTimezone
{
    public const string DEFAULT_TIMEZONE = 'Asia/Jakarta';

    /**
     * Bind the active user's timezone for local "today" and period calculations.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->user()->timezone ?? self::DEFAULT_TIMEZONE;
        $timezone = in_array($candidate, DateTimeZone::listIdentifiers(), true)
            ? $candidate
            : self::DEFAULT_TIMEZONE;

        app()->instance('user.timezone', $timezone);

        return $next($request);
    }
}
