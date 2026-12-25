<?php

namespace App\Http\Middleware;

use App\Services\CustomerPortalAccess;
use Closure;
use Illuminate\Http\Request;

class CustomerPortalSession
{
    public function __construct(private CustomerPortalAccess $access) {}

    public function handle(Request $request, Closure $next)
    {
        $identity = $request->session()->get('customer_portal.identity');
        $customer = $this->access->sessionCustomer($identity);
        if (!$customer) {
            $request->session()->forget('customer_portal');
            return redirect()->route('customer-portal.login')->with('notice', 'Silakan masuk kembali.');
        }
        $identity['last'] = time();
        $request->session()->put('customer_portal.identity', $identity);
        $request->attributes->set('portalCustomer', $customer);
        return $next($request);
    }
}
