<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerPortalHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // Do not mix staff and customer identities in the same browser session.
        if (Auth::check()) {
            return response()->view('customer-portal.staff-session', [], 403)
                ->header('Cache-Control', 'private, no-store');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
