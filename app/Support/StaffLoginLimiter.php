<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class StaffLoginLimiter
{
    private function key(string $purpose, string $value): string
    {
        $secret = (string) config('app.key');
        if ($secret === '') {
            throw new \RuntimeException('Application key is required.');
        }
        return hash_hmac('sha256', 'staff-login:v1:'.$purpose.':'.$value, $secret);
    }

    /**
     * Reserve an attempt BEFORE checking credentials; atomic across requests.
     * Five attempts per username and IP / 60 seconds, sixty per IP / 5 minutes.
     * Reserve the IP budget first to bound new username-key creation.
     */
    public function reserve(string $username, string $ip): ?string
    {
        $pair = $this->key('pair', mb_strtolower(trim($username))."\n".$ip);
        $network = $this->key('ip', $ip);
        if (!$this->consume($network, 60, 300)) return null;
        if (!$this->consume($pair, 5, 60)) return null;

        if (random_int(1, 100) === 1) {
            // Same expiry horizon used by CustomerPortalOtp; never delete active OTP limits.
            try {
                DB::table('customer_portal_limits')->where('expires_at', '<', time()-3600)->delete();
            } catch (\Throwable $e) {
                SecurityAudit::record('staff.limit.cleanup_failed');
            }
        }
        return $pair;
    }

    private function consume(string $key, int $maximum, int $seconds): bool
    {
        return DB::transaction(function () use ($key, $maximum, $seconds) {
            $now = time();
            $table = DB::table('customer_portal_limits');
            $table->insertOrIgnore(['limit_key'=>$key, 'hits'=>0, 'expires_at'=>$now+$seconds]);
            $row = DB::table('customer_portal_limits')->where('limit_key', $key)->lockForUpdate()->first();
            if (!$row) throw new \RuntimeException('Staff login limiter unavailable.');
            $expired = (int) $row->expires_at <= $now;
            if (!$expired && (int) $row->hits >= $maximum) return false;

            DB::table('customer_portal_limits')->where('limit_key',$key)->update([
                'hits'=>$expired ? 1 : (int) $row->hits+1,
                'expires_at'=>$expired ? $now+$seconds : (int) $row->expires_at,
            ]);
            return true;
        }, 3);
    }

    public function clear(string $key): void
    {
        // Clear the successful username/IP bucket, not the aggregate IP budget.
        try {
            DB::table('customer_portal_limits')->where('limit_key', $key)->delete();
        } catch (\Throwable $error) {
            SecurityAudit::record('staff.limit.clear_failed');
        }
    }
}
