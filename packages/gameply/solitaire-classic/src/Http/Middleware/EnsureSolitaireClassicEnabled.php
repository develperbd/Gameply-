<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSolitaireClassicEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('solitaire-classic.enabled', true), 404);

        return $next($request);
    }
}
