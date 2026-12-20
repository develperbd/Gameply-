<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTeenPattiEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('teen-patti.enabled', true), 404);

        return $next($request);
    }
}
