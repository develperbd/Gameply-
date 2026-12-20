<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureLuckyWheelEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('lucky-wheel.enabled', true), 404);

        return $next($request);
    }
}
