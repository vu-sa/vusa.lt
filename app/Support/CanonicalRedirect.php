<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Uri;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class CanonicalRedirect
{
    /**
     * Permanently redirect to a canonical URL while preserving the request's query string
     * minus `lang`. Uses Inertia::location() for Inertia visits so WebKit does not trip on
     * fetch-followed 301s.
     */
    public static function to(Request $request, string $url): RedirectResponse|Response
    {
        $query = Arr::except($request->query(), ['lang']);
        $destination = $query === [] ? $url : (string) Uri::of($url)->withQuery($query);

        return self::respond($request, $destination);
    }

    /**
     * Issue a 301 redirect, or an Inertia 409 location response for Inertia visits.
     */
    public static function respond(Request $request, string $url): RedirectResponse|Response
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location($url);
        }

        return redirect()->to($url, 301);
    }
}
