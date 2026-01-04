<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LogRequests
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        Log::info('HTTP request', [
            'method'     => $request->method(),
            'path'       => $request->path(),                 // без домена и без query
            'route_uri'  => $route?->uri(),                   // шаблон: api/users/{user}
            'route_name' => $route?->getName(),               // если задан name()
            'params'     => $route?->parameters() ?? [],      // параметры роута
            'query'      => $request->query(),                // если нужно отдельно
        ]);

        return $next($request);
    }
}