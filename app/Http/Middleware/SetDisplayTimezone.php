<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetDisplayTimezone
{
    /**
     * Use the browser's timezone (set as a cookie by the layouts) for displaying and parsing local times.
     *
     * shortcut: the first request before the cookie exists falls back to UTC, add a server-side default if first-visit accuracy matters.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = $request->cookie('timezone');

        config(['app.display_timezone' => in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'UTC']);

        return $next($request);
    }
}
