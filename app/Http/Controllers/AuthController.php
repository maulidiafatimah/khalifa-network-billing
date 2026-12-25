<?php

namespace App\Http\Controllers;

use App\Support\StaffLoginLimiter;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $request, StaffLoginLimiter $limiter)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $key = $limiter->reserve($credentials['username'], (string) $request->ip());
        if ($key === null) {
            SecurityAudit::record('staff.login.throttled');
            return back()->withInput($request->only('username'))
                ->with('error', 'Terlalu banyak percobaan login. Tunggu sebentar sebelum mencoba kembali.');
        }

        // Portal customers must use WhatsApp OTP, never the staff session.
        if (Auth::attemptWhen($credentials, fn ($user) =>
            in_array($user->role, ['admin', 'manager', 'kolektor'], true))) {
            $request->session()->regenerate();
            $request->session()->forget('customer_portal');
            $limiter->clear($key);
            $user = Auth::user();
            SecurityAudit::record('staff.login.success', ['actor_id'=>(int) $user->id, 'role'=>$user->role]);

            return redirect()->route($user->isKolektor() ? 'kolektor.pembayaran' : 'dashboard');
        }

        SecurityAudit::record('staff.login.failed');
        return back()->withInput($request->only('username'))
            ->with('error', 'Username atau password salah.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            SecurityAudit::record('staff.logout', ['actor_id'=>(int) Auth::id(), 'role'=>Auth::user()->role]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
