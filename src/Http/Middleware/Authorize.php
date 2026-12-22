<?php

namespace Stepanenko3\LogsTool\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Nova\Nova;
use Stepanenko3\LogsTool\LogsTool;
use Symfony\Component\HttpFoundation\Response;

class Authorize
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        // The registered instance carries the ->canSee() callback; a new one from the container would not.
        $tool = collect(Nova::registeredTools())->first(fn ($tool) => $tool instanceof LogsTool);

        return $tool?->authorize($request)
            ? $next($request)
            : abort(403);
    }
}
