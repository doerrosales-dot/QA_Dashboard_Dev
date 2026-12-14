<?php

namespace App;

use Illuminate\Support\Str;

enum ProjectType: string
{
    case Marketplaces = 'Marketplaces';
    case PsSwpFrontend = 'PS & SWP: Frontend';
    case PsSwpBackend = 'PS & SWP: Back-end';
    case GoGreen = 'GO Green';

    public function label(): string
    {
        return $this->value;
    }

    public static function tryFromLabel(?string $value): ?self
    {
        $normalized = self::normalize((string) $value);

        if ($normalized === '') {
            return null;
        }

        foreach (self::cases() as $type) {
            if (self::normalize($type->value) === $normalized) {
                return $type;
            }
        }

        return match ($normalized) {
            'psswpbackend', 'psswpbackendend' => self::PsSwpBackend,
            'psswpfrontend' => self::PsSwpFrontend,
            'gogreen' => self::GoGreen,
            'marketplaces' => self::Marketplaces,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_map(
            fn (self $type): string => $type->value,
            self::cases(),
        );
    }

    private static function normalize(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/u', '')
            ->toString();
    }
}
