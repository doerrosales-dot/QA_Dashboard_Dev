<?php

namespace App;

use Illuminate\Support\Str;

enum CardKind: string
{
    case Bug = 'bug';
    case BugFix = 'bugfix';
    case Task = 'task';

    public function label(): string
    {
        return match ($this) {
            self::Bug => 'Bug',
            self::BugFix => 'Bugfix',
            self::Task => 'Task',
        };
    }

    public static function fromLabel(?string $name): ?self
    {
        $normalized = Str::of((string) $name)
            ->lower()
            ->replaceMatches('/[\s_-]+/u', '')
            ->toString();

        return match ($normalized) {
            'bug', 'bugs' => self::Bug,
            'bugfix', 'bugfixes' => self::BugFix,
            'task', 'tasks' => self::Task,
            default => null,
        };
    }
}
