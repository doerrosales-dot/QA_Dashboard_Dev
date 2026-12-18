<?php

namespace App\Support;

class QaExecutionMode
{
    public const SESSION_KEY = 'qa.simulation_mode';

    public static function isSimulation(): bool
    {
        if (session()->has(self::SESSION_KEY)) {
            return (bool) session(self::SESSION_KEY);
        }

        return (bool) config('qa.simulation_mode');
    }

    public static function isLive(): bool
    {
        return ! self::isSimulation();
    }

    public static function setSimulation(bool $enabled): void
    {
        session([self::SESSION_KEY => $enabled]);
        config([self::SESSION_KEY => $enabled]);
    }

    public static function toggle(): bool
    {
        $next = ! self::isSimulation();
        self::setSimulation($next);

        return $next;
    }

    /**
     * Apply the effective mode into config so existing config('qa.simulation_mode') reads stay correct.
     */
    public static function applyToConfig(): void
    {
        config(['qa.simulation_mode' => self::isSimulation()]);
    }
}
