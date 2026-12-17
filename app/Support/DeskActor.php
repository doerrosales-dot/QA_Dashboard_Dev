<?php

namespace App\Support;

use App\Models\QaAuditLog;
use App\Models\User;

class DeskActor
{
    public const DEFAULT_NAME = 'QA Operator';

    public const DEFAULT_ROLE = 'QA Engineer';

    public static function name(): string
    {
        $name = session('desk.actor_name');

        if (is_string($name) && filled($name)) {
            return $name;
        }

        return self::DEFAULT_NAME;
    }

    public static function role(): string
    {
        $role = session('desk.actor_role');

        if (is_string($role) && in_array($role, QaAuditLog::ROLES, true)) {
            return $role;
        }

        return self::DEFAULT_ROLE;
    }

    public static function remember(string $name, string $role, ?int $userId = null): void
    {
        session([
            'desk.authenticated' => true,
            'desk.actor_name' => $name,
            'desk.actor_role' => in_array($role, QaAuditLog::ROLES, true) ? $role : self::DEFAULT_ROLE,
            'desk.user_id' => $userId,
        ]);
    }

    public static function forget(): void
    {
        session()->forget([
            'desk.authenticated',
            'desk.actor_name',
            'desk.actor_role',
            'desk.user_id',
        ]);
    }

    public static function fromUser(User $user): void
    {
        self::remember(
            $user->name,
            $user->deskRoleLabel(),
            $user->id,
        );
    }

    /**
     * Admin user management is available to QA Lead / Ops Approver desk roles
     * (operator Auth accounts or shared-password sessions with that role).
     */
    public static function canManageUsers(): bool
    {
        $user = auth()->user();

        if ($user instanceof User && $user->isDeskAdmin()) {
            return true;
        }

        return in_array(self::role(), ['QA Lead', 'Ops Approver'], true);
    }
}
