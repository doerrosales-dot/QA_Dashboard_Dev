<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QaAuditLog extends Model
{
    public const ROLES = [
        'QA Lead',
        'QA Engineer',
        'Developer',
        'Ops Approver',
        'System',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'actor_name',
        'actor_role',
        'action',
        'target_type',
        'target_id',
        'summary',
        'details',
    ];

    public static function record(
        string $actorName,
        string $actorRole,
        string $action,
        string $summary,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $details = null,
    ): self {
        return self::query()->create([
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'summary' => $summary,
            'details' => $details,
        ]);
    }
}
