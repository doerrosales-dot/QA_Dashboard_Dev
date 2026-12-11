<?php

namespace App\Support;

class TrelloBoardRef
{
    public static function isId(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9]{8}$/', $value) === 1
            || preg_match('/^[a-f0-9]{24}$/i', $value) === 1;
    }

    public static function parse(string $value): ?string
    {
        $value = trim($value);

        if (self::isId($value)) {
            return $value;
        }

        $url = SafeUrl::https($value);

        if ($url === null) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (! in_array($host, ['trello.com', 'www.trello.com'], true)) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        if (preg_match('#^/b/([A-Za-z0-9]{8}|[a-fA-F0-9]{24})(?:/|$)#', $path, $match) !== 1) {
            return null;
        }

        return $match[1];
    }
}
