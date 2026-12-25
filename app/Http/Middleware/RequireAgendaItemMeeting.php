<?php

namespace App\Http\Middleware;

use App\Models\Pivots\AgendaItem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAgendaItemMeeting
{
    public function handle(Request $request, Closure $next): Response
    {
        $item = $request->route('agendaItem');
        abort_unless($item instanceof AgendaItem && $item->meeting !== null, 404);

        return $next($request);
    }
}
