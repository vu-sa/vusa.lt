<?php

namespace App\Http\Middleware;

use App\Services\LiveRecordChanges;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class CollectLiveRecordChanges
{
    public function __construct(private LiveRecordChanges $changes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->changes->start();

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->changes->finish($request->user(), toOthers: true);
    }
}
