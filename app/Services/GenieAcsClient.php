<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GenieAcsClient
{
    private const PROJECTION = '_id,_deviceId,_lastInform,InternetGatewayDevice.DeviceInfo.ModelName,Device.DeviceInfo.ModelName';

    /**
     * Read only. Request only identity and inform metadata, never WiFi keys,
     * PPPoE credentials, connection request passwords or entire device trees.
     */
    private function read(array $query, int $limit, int $skip = 0): array
    {
        $url = rtrim((string) config('genieacs.url'), '/');
        $local = in_array($url, [
            'http://127.0.0.1:7557',
            'http://localhost:7557',
        ], true);

        if (!$local) {
            $approved = rtrim((string) config('genieacs.allowed_nbi_url', ''), '/');

            if ($approved === '' || $approved !== $url ||
                !preg_match('~^https?://[A-Za-z0-9.-]+(?::[0-9]{1,5})?$~D', $url)) {
                throw new RuntimeException('Alamat NBI belum disetujui.');
            }

            $parts = parse_url($url);
            $host = $parts['host'] ?? '';
            $scheme = $parts['scheme'] ?? '';

            $private = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                && preg_match('/^(10\.|172\.(1[6-9]|2[0-9]|3[01])\.|192\.168\.)/', $host);

            if ($scheme !== 'https' &&
                (!$private || ($parts['port'] ?? 0) !== 7557)) {
                throw new RuntimeException('NBI HTTP harus menggunakan jaringan privat.');
            }
        }

        $request = Http::acceptJson()
            ->connectTimeout(2)
            ->timeout(4)
            ->withoutRedirecting();

        $auth = strtolower((string) config('genieacs.nbi_auth', 'none'));

        if ($auth !== 'none' && !str_starts_with($url, 'https://')) {
            throw new RuntimeException('Koneksi dengan kredensial memerlukan HTTPS.');
        }

        if ($auth === 'basic') {
            $username = (string) config('genieacs.nbi_username');
            $password = (string) config('genieacs.nbi_password');

            if ($username === '' || $password === '') {
                throw new RuntimeException('Kredensial NBI belum lengkap.');
            }

            $request = $request->withBasicAuth($username, $password);
        } elseif ($auth === 'bearer') {
            $token = (string) config('genieacs.nbi_token');

            if ($token === '') {
                throw new RuntimeException('Token NBI belum tersedia.');
            }

            $request = $request->withToken($token);
        } elseif ($auth !== 'none') {
            throw new RuntimeException('Metode autentikasi NBI tidak valid.');
        }

        $response = $request->get($url.'/devices', [
                'query' => json_encode((object) $query, JSON_THROW_ON_ERROR),
                'projection' => self::PROJECTION,
                'sort' => json_encode(['_id' => 1], JSON_THROW_ON_ERROR),
                'limit' => $limit,
                'skip' => $skip,
            ]);
        if (!$response->successful()) {
            throw new RuntimeException('NBI belum dapat diakses.');
        }
        $raw = $response->json();
        if (!is_array($raw) || !array_is_list($raw) || !str_starts_with(ltrim($response->body()), '[') || count($raw) > $limit) {
            throw new RuntimeException('Respons NBI tidak valid.');
        }

        $items = [];
        foreach ($raw as $row) {
            if (!is_array($row) || !is_string($row['_id'] ?? null) || $row['_id'] === '') {
                throw new RuntimeException('Identitas perangkat tidak valid.');
            }
            $items[] = $this->normalize($row);
        }
        $header = $response->header('total');
        if ($header === '' || $header === null) $header = $response->header('X-Total-Count');
        $total = is_string($header) && ctype_digit($header) ? (int) $header : null;
        if ($total === null && $skip === 0 && count($items) < $limit) {
            $total = count($items);
        }
        if ($total !== null && $total < count($items)) {
            throw new RuntimeException('Jumlah perangkat tidak valid.');
        }
        return ['items' => $items, 'total' => $total];
    }

    public static function key(string $id): string
    {
        return hash('sha256', $id);
    }

    public function recentMinutes(): int
    {
        return max(1, (int) config('genieacs.recent_minutes', 15));
    }

    private function normalize(array $raw): array
    {
        $identity = is_array($raw['_deviceId'] ?? null) ? $raw['_deviceId'] : [];
        $safeString = fn ($v) => is_string($v) && $v !== '' ? mb_substr($v, 0, 255) : null;
        $model = data_get($raw, 'Device.DeviceInfo.ModelName._value')
            ?? data_get($raw, 'InternetGatewayDevice.DeviceInfo.ModelName._value');
        $last = null;
        try {
            if (is_string($raw['_lastInform'] ?? null) && $raw['_lastInform'] !== '') {
                $last = CarbonImmutable::parse($raw['_lastInform'], 'UTC');
            }
        } catch (Throwable) {
            // Unknown inform is not proof that a router is offline.
        }
        $now = CarbonImmutable::now('UTC');
        $recent = $last !== null && $last->lte($now) && $last->gte($now->subMinutes($this->recentMinutes()));
        return [
            'id' => $raw['_id'],
            'key' => self::key($raw['_id']),
            'manufacturer' => $safeString($identity['_Manufacturer'] ?? null),
            'model' => $safeString($model) ?? $safeString($identity['_ProductClass'] ?? null),
            'serial' => $safeString($identity['_SerialNumber'] ?? null),
            'last_inform' => $last ? $last->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB' : null,
            'state' => !$last || $last->gt($now) ? 'unknown' : ($recent ? 'recent' : 'stale'),
        ];
    }

    public function page(int $page = 1, string $search = ''): array
    {
        $query = $search === '' ? [] : ['$or' => [
            ['_id' => $search], ['_deviceId._SerialNumber' => $search],
        ]];
        try {
            return ['connected' => true] + $this->read($query, 25, (max(1, $page) - 1) * 25);
        } catch (Throwable) {
            return ['connected' => false, 'items' => [], 'total' => null];
        }
    }

    public function device(string $id): array
    {
        try {
            $result = $this->read(['_id' => $id], 1);
            $device = $result['items'][0] ?? null;
            if ($device !== null && $device['id'] !== $id) {
                throw new RuntimeException('Identitas perangkat tidak cocok.');
            }
            return ['connected' => true, 'device' => $device];
        } catch (Throwable) {
            return ['connected' => false, 'device' => null];
        }
    }

    public function summary(): array
    {
        $empty = ['connected' => false, 'total' => null, 'recent' => null, 'other' => null];
        try {
            $total = $this->read([], 1)['total'];
        } catch (Throwable) {
            return $empty;
        }

        $summary = ['connected' => true, 'total' => $total, 'recent' => null, 'other' => null];
        if ($total === 0) {
            return array_merge($summary, ['recent' => 0, 'other' => 0]);
        }
        if ($total === null) return $summary;

        try {
            $now = CarbonImmutable::now('UTC');
            $recent = $this->read(['_lastInform' => [
                '$gte' => $now->subMinutes($this->recentMinutes())->format('Y-m-d H:i:s O'),
                '$lte' => $now->format('Y-m-d H:i:s O'),
            ]], 1)['total'];
            if ($recent !== null && $recent <= $total) {
                $summary['recent'] = $recent;
                $summary['other'] = $total - $recent;
            }
        } catch (Throwable) {
            // Total remains valid even if the secondary count fails.
        }
        return $summary;
    }
}
