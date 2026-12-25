<?php

namespace App\Http\Middleware;

class AdminOnly
{
    public function handle($request, $next)
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Anda tidak memiliki akses ke halaman tersebut.');
        return $next($request);
    }
}
