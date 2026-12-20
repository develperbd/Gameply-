<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureRummyArenaEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('rummy-arena.enabled', true), 404);

        return $next($request);
    }
}
