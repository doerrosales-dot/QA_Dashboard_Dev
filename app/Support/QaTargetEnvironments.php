<?php

namespace App\Support;

class QaTargetEnvironments
{
    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(config('qa.environments', []));
    }

    public static function isValid(string $environment): bool
    {
        return in_array($environment, self::keys(), true);
    }

    public static function normalize(?string $environment, string $default = 'live'): string
    {
        $environment = is_string($environment) ? $environment : '';

        return self::isValid($environment) ? $environment : $default;
    }

    public static function isLiveLike(string $environment): bool
    {
        return in_array($environment, ['live', 'live_www'], true);
    }

    public static function url(string $environment): string
    {
        $environment = self::normalize($environment);

        return rtrim((string) config("qa.environments.{$environment}"), '/');
    }

    public static function label(string $environment): string
    {
        $labels = config('qa.environment_labels', []);

        if (is_array($labels) && isset($labels[$environment]) && is_string($labels[$environment])) {
            return $labels[$environment];
        }

        return match ($environment) {
            'local' => 'Local',
            'dev' => 'Dev / Staging',
            'live' => 'Live (internal)',
            'live_www' => 'Live (www)',
            default => strtoupper($environment),
        };
    }

    /**
     * Laravel validation `in:` rule value.
     */
    public static function validationIn(): string
    {
        return implode(',', self::keys());
    }
}
