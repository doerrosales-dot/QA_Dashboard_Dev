<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'approved_at', 'approved_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $connection = 'mongodb';

    public const ROLE_QA_LEAD = 'qa_lead';

    public const ROLE_QA_ENGINEER = 'qa_engineer';

    public const ROLE_OPS_APPROVER = 'ops_approver';

    public const ROLE_DEVELOPER = 'developer';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return [
            self::ROLE_QA_LEAD => 'QA Lead',
            self::ROLE_QA_ENGINEER => 'QA Engineer',
            self::ROLE_OPS_APPROVER => 'Ops Approver',
            self::ROLE_DEVELOPER => 'Developer',
        ];
    }

    /**
     * Roles that may be requested during public registration.
     *
     * @return array<string, string>
     */
    public static function requestableRoleOptions(): array
    {
        return collect(self::roleOptions())
            ->except(self::ROLE_QA_LEAD)
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isDeskAdmin(): bool
    {
        return $this->role === self::ROLE_QA_LEAD && $this->isApproved();
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function deskRoleLabel(): string
    {
        return self::roleOptions()[$this->role] ?? 'QA Engineer';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending approval',
            self::STATUS_REJECTED => 'Rejected',
            default => 'Approved',
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
