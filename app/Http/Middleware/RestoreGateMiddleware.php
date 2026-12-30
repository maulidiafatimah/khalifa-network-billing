<?php

namespace App\Http\Middleware;

use App\Services\RestoreGate;
use App\Services\RestoreTicket;
use Closure;
use Illuminate\Http\Request;

final class RestoreGateMiddleware
{
    public function __construct(private RestoreGate $gate, private RestoreTicket $tickets) {}

    public function handle(Request $request, Closure $next)
    {
        if (!$this->gate->enabled()) return $next($request);
        $exclusive = $request->routeIs('settings.database.restore') && $request->isMethod('POST');
        if ($exclusive) {
            // Unauthenticated requests cannot monopolize the exclusive lock:
            // the ticket is only issued after the Admin authenticates and previews.
            try { $this->tickets->decode($request->input('restore_ticket')); }
            catch (\Throwable) { return $this->unavailable($request,422,'Preview tidak valid atau kedaluwarsa. Kembali ke Pengaturan dan periksa file lagi.'); }
        }
        try {
            $this->gate->acquire($exclusive);
        } catch (\Throwable) {
            return $this->unavailable($request,503,'Sistem sedang sibuk atau menjalankan pemulihan. Tunggu sebentar, lalu buka kembali halaman sebelumnya.');
        }
        try {
            return $next($request);
        } finally {
            // This middleware runs outside StartSession; release only after
            // session writes have completed, including logout after restore.
            $this->gate->release();
        }
    }

    private function unavailable(Request $request,int $status,string $message)
    {
        $response = $request->expectsJson()
            ? response()->json(['message'=>$message],$status)
            : response($message,$status,['Content-Type'=>'text/plain; charset=UTF-8']);
        $response->headers->set('Cache-Control','no-store');
        if ($status===503) $response->headers->set('Retry-After','5');
        return $response;
    }
}
