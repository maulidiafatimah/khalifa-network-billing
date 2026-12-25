<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Support\SecurityAudit;
use Illuminate\Support\Facades\Auth;

class KhalifaSecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $actor = Auth::user();
        $route = $request->route();
        $name = $route?->getName();
        $method = $request->method();
        $track = $actor && in_array($method, ['POST','PUT','PATCH','DELETE'], true)
            && $name && $name !== 'logout';

        // Record an attempt and the resulting HTTP response. A redirect is NOT proof
        // that business data was committed (e.g. validation can also redirect).
        $context = [];
        if ($track) {
            $context = ['actor_id'=>(int) $actor->id, 'role'=>$actor->role, 'route'=>$name, 'method'=>$method];
            foreach (['id','link','payment'] as $parameter) {
                $value = $route->parameter($parameter);
                if ((is_string($value) || is_int($value)) && ctype_digit((string) $value)) {
                    $context['target_id'] = (int) $value;
                    break;
                }
            }
            SecurityAudit::record('staff.action.attempt', $context);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            if ($track) SecurityAudit::record('staff.action.exception', $context);
            throw $e;
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if (!$response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if ($actor || Auth::check() || $request->is('login','portal','portal/*') || $request->path() === '/') {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }
        if ($track) SecurityAudit::record('staff.action.response', $context+['status'=>$response->getStatusCode()]);
        return $response;
    }
}
