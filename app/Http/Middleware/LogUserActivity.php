<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->user() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $routeName = $request->route()?->getName() ?? $request->path();
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'event' => 'http.mutation',
                'description' => mb_substr($request->method().' '.$routeName.' (HTTP '.$response->getStatusCode().')', 0, 500),
                'properties' => ['route' => $routeName, 'method' => $request->method(), 'status' => $response->getStatusCode()],
                'ip_address' => $request->ip(),
            ]);
        }
        return $response;
    }
}