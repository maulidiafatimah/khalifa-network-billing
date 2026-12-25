<?php

namespace App\Support;

/**
 * Preserve whitelisted filters only when the form came from its own index.
 * Returns query parameters, never a redirect URL supplied by the browser.
 */
final class UxReturnContext
{
    public static function query(string $route, array $allowed, array $defaults = []): array
    {
        $referer = request()->headers->get('referer');
        if (!is_string($referer) || strlen($referer) > 8192) {
            return [];
        }
        $source = parse_url($referer);
        $target = parse_url(route($route));
        if (!is_array($source) || !is_array($target)) {
            return [];
        }
        foreach (['scheme', 'host', 'port', 'path'] as $part) {
            if (($source[$part] ?? null) !== ($target[$part] ?? null)) {
                return [];
            }
        }
        if (isset($source['user']) || isset($source['pass'])) {
            return [];
        }

        parse_str($source['query'] ?? '', $params);
        $result = $defaults;
        foreach ($allowed as $key) {
            $value = $params[$key] ?? null;
            if (!is_string($value) || strlen($value) > 512) {
                continue;
            }
            if ($key === 'page' && (!ctype_digit($value) || (int) $value < 1 || (int) $value > 1000000)) {
                continue;
            }
            $result[$key] = $value;
        }
        return $result;
    }
}
