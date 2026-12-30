<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppNodeClient
{
    private function call(string $method, string $path, array $payload = [], int $timeout = 8, int $connectTimeout = 3): array
    {
        $token = (string) config('khalifa_whatsapp.token');
        $port = (int) config('khalifa_whatsapp.port', 3210);
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return ['state' => 'NotConfigured'];
        }
        $base = rtrim(trim((string)config('khalifa_whatsapp.url','')), '/');
        if ($base === '') {
            if ($port < 1024 || $port > 65535) return ['state'=>'NotConfigured'];
            $base = 'http://127.0.0.1:'.$port;
        }
        $parts = parse_url($base);
        if (!$parts || !in_array($parts['scheme'] ?? '', ['http','https'], true)
            || empty($parts['host']) || isset($parts['user'],$parts['pass']) || isset($parts['user'])
            || isset($parts['query']) || isset($parts['fragment']) || !empty($parts['path'])) {
            return ['state'=>'NotConfigured'];
        }
        try {
            $http = Http::withToken($token)->acceptJson()->connectTimeout($connectTimeout)->timeout($timeout)
                ->withoutRedirecting();
            $url = $base.$path;
            $response = $method === 'POST' ? $http->post($url, $payload) : $http->get($url);
            if (in_array($response->status(),[401,403],true)) return ['state'=>'Unauthorized'];
            $data = $response->json();
            return is_array($data) && isset($data['state']) ? $data : ['state'=>'Offline'];
        } catch (\Throwable $error) {
            // Never log payloads: PDF and customer phone are private.
            return ['state'=>'Offline'];
        }
    }

    public function status(): array
    {
        return $this->call('GET', '/status');
    }

    // Dashboard status is read-only. Avoid blocking other requests on the
    // single-process local development server if Node is unavailable.
    // Dispatch, OTP, restore, and logout keep the existing timeouts.
    public function panelStatus(): array
    {
        return $this->call('GET', '/status', [], 2, 1);
    }

    public function receipt(string $key): array
    {
        return $this->call('GET', '/receipt/'.rawurlencode($key));
    }

    public function quiesce(string $lease): array
    {
        return $this->call('POST', '/quiesce', ['lease'=>$lease]);
    }

    public function resume(string $lease): array
    {
        return $this->call('POST', '/resume', ['lease'=>$lease]);
    }

    public function disconnect(string $connectionId): array
    {
        return $this->call('POST', '/disconnect', ['connectionId'=>$connectionId]);
    }

    public function send(array $payload): array
    {
        return $this->call('POST', '/send', $payload, 90);
    }
}
