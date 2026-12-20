<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureThreeCardPokerEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('three-card-poker.enabled', true), 404);

        return $next($request);
    }
}
