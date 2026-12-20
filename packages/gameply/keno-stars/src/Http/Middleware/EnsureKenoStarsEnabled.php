<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureKenoStarsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('keno-stars.enabled', true), 404);

        return $next($request);
    }
}
