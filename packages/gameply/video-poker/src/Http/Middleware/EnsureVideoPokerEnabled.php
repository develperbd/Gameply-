<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureVideoPokerEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('video-poker.enabled', true), 404);

        return $next($request);
    }
}
