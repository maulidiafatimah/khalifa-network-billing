<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerPortalOtp
{
    private const OTP_TTL = 300;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private CustomerPortalAccess $access, private WhatsAppNodeClient $node) {}

    private function digest(string $value): string
    {
        $key = (string) config('app.key');
        if ($key === '') throw new \RuntimeException('APP_KEY is required.');
        return hash_hmac('sha256', $value, $key);
    }

    // Durable DB limits: work even when the Laravel cache table is absent.
    // Lock all required keys in a stable order before incrementing any of them.
    private function limit(array $rules): bool
    {
        $hashed = [];
        foreach ($rules as $key => [$max, $seconds]) {
            $hashed[$this->digest('limit:'.$key)] = [$max, $seconds];
        }
        ksort($hashed);
        return DB::transaction(function () use ($hashed) {
            $now = time();
            foreach ($hashed as $key => [$max, $seconds]) {
                DB::table('customer_portal_limits')->insertOrIgnore([
                    'limit_key' => $key, 'hits' => 0, 'expires_at' => $now + $seconds,
                ]);
                $row = DB::table('customer_portal_limits')->where('limit_key', $key)->lockForUpdate()->first();
                if ((int) $row->expires_at > $now && (int) $row->hits >= $max) return false;
            }
            foreach ($hashed as $key => [$max, $seconds]) {
                $row = DB::table('customer_portal_limits')->where('limit_key', $key)->first();
                $expired = (int) $row->expires_at <= $now;
                DB::table('customer_portal_limits')->where('limit_key', $key)->update([
                    'hits' => $expired ? 1 : ((int) $row->hits + 1),
                    'expires_at' => $expired ? $now + $seconds : $row->expires_at,
                ]);
            }
            return true;
        }, 3);
    }

    public function requestAllowed(string $phone, string $ip): bool
    {
        // IP limit also charges attempts using different/unknown phone numbers.
        if (!$this->limit(['request-ip:'.$ip => [8, 900]])) return false;
        return $this->limit(['request-cooldown:'.$phone => [1, 60], 'request-phone:'.$phone => [3, 900]]);
    }

    public function verifyAllowed(string $ip): bool
    {
        return $this->limit(['verify-ip:'.$ip => [25, 900]]);
    }

    private function testGrant(array $payload): array
    {
        $expires = time() + 120;
        $input = implode("\n", [
            'dashboard-v1', $payload['key'], $payload['phone'], (string) $expires,
            hash('sha256', $payload['text']), hash('sha256', ''), '',
        ]);
        return ['expires' => $expires, 'signature' => hash_hmac('sha256', $input, (string) config('khalifa_whatsapp.token'))];
    }

    public function issue(string $phone): string
    {
        $customer = $this->access->uniqueCustomer($phone);
        $challenge = bin2hex(random_bytes(32));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $phoneKey = $this->digest('phone:'.$phone);
        $expires = time() + self::OTP_TTL;
        DB::table('customer_portal_otps')->upsert([[
            'phone_key' => $phoneKey,
            'challenge_id' => $challenge,
            'customer_id' => $customer?->id,
            'code_hash' => $this->digest('otp:'.$challenge.':'.$code),
            'attempts' => 0, 'expires_at' => $expires, 'used' => false,
        ]], ['phone_key'], ['challenge_id', 'customer_id', 'code_hash', 'attempts', 'expires_at', 'used']);

        // Uniform public response for unknown, shared and unauthorized numbers.
        // Never log or return the OTP, even if the gateway is unavailable.
        if (!$customer) return $challenge;
        $status = $this->node->status();
        $testing = (bool) config('khalifa_whatsapp.test_mode', true);
        if (($status['state'] ?? '') !== 'Ready' || !empty($status['busy'])
            || !isset($status['testMode']) || (bool) $status['testMode'] !== $testing
            || ($testing && ($status['testPolicy'] ?? null) !== 'dashboard-v1')) {
            $this->invalidate($challenge);
            return $challenge;
        }
        $company = Setting::where('key', 'company_name')->value('value') ?? 'Khalifa Network';
        $payload = [
            'key' => (string) Str::uuid(), 'phone' => $phone,
            'text' => "Kode login Portal Pelanggan ".$company.": ".$code."\n\nBerlaku 5 menit. Jangan berikan kode ini kepada siapa pun, termasuk Admin. Abaikan jika Anda tidak meminta login.",
        ];
        // Recheck current customer and approval after checking gateway readiness.
        $fresh = Pelanggan::find($customer->id);
        if (!$fresh || !$this->access->allowed($fresh, $phone)) {
            $this->invalidate($challenge);
            return $challenge;
        }
        if ($testing) $payload['testGrant'] = $this->testGrant($payload);
        $reply = $this->node->send($payload);
        // 'Offline' / 'uncertain' can mean WA received the request already.
        // Allow verification of that code, but never send it again automatically.
        if (in_array($reply['state'] ?? '', ['waiting', 'rejected', 'NotConfigured'], true)) {
            $this->invalidate($challenge);
        }
        return $challenge;
    }

    private function invalidate(string $challenge): void
    {
        DB::table('customer_portal_otps')->where('challenge_id', $challenge)->update(['used'=>true]);
    }

    public function verify(string $challenge, string $phone, string $code): ?Pelanggan
    {
        return DB::transaction(function () use ($challenge, $phone, $code) {
            $row = DB::table('customer_portal_otps')->where('challenge_id', $challenge)
                ->where('phone_key', $this->digest('phone:'.$phone))->lockForUpdate()->first();
            if (!$row || $row->used || (int) $row->expires_at <= time()
                || (int) $row->attempts >= self::MAX_ATTEMPTS) return null;
            $query = DB::table('customer_portal_otps')->where('challenge_id', $challenge);
            $attempts = (int) $row->attempts + 1;
            $query->update(['attempts' => $attempts, 'used' => $attempts >= self::MAX_ATTEMPTS]);
            if (!$row->customer_id || !hash_equals($row->code_hash, $this->digest('otp:'.$challenge.':'.$code))) {
                return null;
            }
            // Verify the current identity again, not only the snapshot at issue time.
            $customer = $this->access->uniqueCustomer($phone);
            $query->update(['used' => true]);
            return $customer && (int) $customer->id === (int) $row->customer_id ? $customer : null;
        }, 3);
    }

    public function cleanup(): void
    {
        // Keep only short-lived hashes/limits, never clear active challenges.
        DB::table('customer_portal_otps')->where('expires_at', '<', time()-3600)->delete();
        DB::table('customer_portal_limits')->where('expires_at', '<', time()-3600)->delete();
    }
}
