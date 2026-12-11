<?php

namespace App\Support;

class SafeUrl
{
    public static function https(?string $url): ?string
    {
        return self::allowed($url, ['https']);
    }

    public static function http(?string $url): ?string
    {
        return self::allowed($url, ['http', 'https']);
    }

    public static function trelloCard(?string $url): ?string
    {
        $safe = self::https($url);

        if ($safe === null) {
            return null;
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));

        if (! in_array($host, ['trello.com', 'www.trello.com'], true)) {
            return null;
        }

        return $safe;
    }

    /**
     * @param  list<string>  $schemes
     */
    private static function allowed(?string $url, array $schemes): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        if (preg_match('/[\s\\\\]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, $schemes, true) || $host === '') {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }
}
