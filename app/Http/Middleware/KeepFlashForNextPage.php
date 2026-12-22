<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Background admin API calls share the page's session, and Laravel drops flash data after
 * the next request of any kind. Without this, one could use up a message before its page loads.
 */
class KeepFlashForNextPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->session()->reflash();

        return $next($request);
    }
}
