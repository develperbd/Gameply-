<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureDragonTigerEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('dragon-tiger.enabled', true), 404);

        return $next($request);
    }
}
