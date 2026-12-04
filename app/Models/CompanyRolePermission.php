<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyRolePermission extends Model
{
    protected $fillable = [
        'company_id',
        'branch_id',
        'role',
        'permissions',
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \App\Providers\AppServiceProvider::clearPermissionsCache();
        });

        static::deleted(static function (): void {
            \App\Providers\AppServiceProvider::clearPermissionsCache();
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
