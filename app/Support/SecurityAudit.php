<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

final class SecurityAudit
{
    public static function record(string $event, array $context = []): void
    {
        // Whitelist metadata; NEVER write request body, tokens, credentials, OTP,
        // phone, customer name, invoice contents, or query string.
        $safe = array_intersect_key($context, array_flip([
            'actor_id', 'role', 'route', 'method', 'target_id',
            'status', 'outcome', 'customer_id',
        ]));
        try {
            Log::build(config('khalifa_security.audit'))->info($event, $safe);
        } catch (\Throwable $error) {
            // Logging failure must not repeat or roll back an already committed payment.
            // Ops should monitor storage/logs and provision restricted persistent storage.
            error_log('Khalifa security audit log unavailable.');
        }
    }

    public static function newPasswordRules(): array
    {
        return ['required','string','min:12','max:72', function ($attribute, $value, $fail) {
            if (is_string($value) && (strlen($value)>72 || str_contains($value, "\0"))) {
                $fail('Password maksimal 72 byte dan tidak boleh mengandung karakter null.');
            }
        }];
    }
}
