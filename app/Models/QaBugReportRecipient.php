<?php

namespace App\Models;

use Database\Factories\QaBugReportRecipientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class QaBugReportRecipient extends Model
{
    /** @use HasFactory<QaBugReportRecipientFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'name',
        'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<QaBugReportRecipient>  $query
     * @return Builder<QaBugReportRecipient>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
