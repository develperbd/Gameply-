<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCaribbeanPokerEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('caribbean-poker.enabled', true), 404);

        return $next($request);
    }
}
