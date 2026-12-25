<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppNodeClient
{
    private function call(string $method, string $path, array $payload = [], int $timeout = 8): array
    {
        $token = (string) config('khalifa_whatsapp.token');
        $port = (int) config('khalifa_whatsapp.port', 3210);
        if (!preg_match('/^[a-f0-9]{64}$/i', $token) || $port < 1024 || $port > 65535) {
            return ['state' => 'NotConfigured'];
        }
        try {
            $http = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout($timeout)
                ->withoutRedirecting();
            $url = 'http://127.0.0.1:'.$port.$path;
            $response = $method === 'POST' ? $http->post($url, $payload) : $http->get($url);
            if ($response->status() === 401) return ['state'=>'NotConfigured'];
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

    public function receipt(string $key): array
    {
        return $this->call('GET', '/receipt/'.rawurlencode($key));
    }

    public function send(array $payload): array
    {
        return $this->call('POST', '/send', $payload, 90);
    }
}
