<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_QA_LEAD = 'qa_lead';

    public const ROLE_QA_ENGINEER = 'qa_engineer';

    public const ROLE_OPS_APPROVER = 'ops_approver';

    public const ROLE_DEVELOPER = 'developer';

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isDeskAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_QA_LEAD, self::ROLE_OPS_APPROVER], true);
    }

    public function deskRoleLabel(): string
    {
        return self::roleOptions()[$this->role] ?? 'QA Engineer';
    }
}
