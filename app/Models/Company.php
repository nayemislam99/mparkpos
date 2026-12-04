<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'trade_name',
        'logo',
        'bin',
        'tin',
        'business_type',
        'subscription_plan',
        'subscription_status',
        'subscription_starts_at',
        'subscription_ends_at',
        'max_branches',
        'max_users',
        'email',
        'phone',
        'address',
        'is_active',
        'deactivated_at',
        'deactivated_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'deactivated_at' => 'datetime',
        'subscription_starts_at' => 'date',
        'subscription_ends_at' => 'date',
        'max_branches' => 'integer',
        'max_users' => 'integer',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function headOfficeBranch(): HasOne
    {
        return $this->hasOne(Branch::class)->where('is_head_office', true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->whereIn('type', ['store_admin', 'company_admin'])->oldest('id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function rolePermissions(): HasMany
    {
        return $this->hasMany(CompanyRolePermission::class);
    }

    public function isSubscriptionActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (in_array(strtolower((string) $this->subscription_status), ['expired', 'cancelled', 'suspended'], true)) {
            return false;
        }

        if ($this->subscription_ends_at) {
            return $this->subscription_ends_at->endOfDay()->isFuture();
        }

        return true;
    }

    public function daysRemaining(): ?int
    {
        if (! $this->subscription_ends_at) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->subscription_ends_at->endOfDay(), false);
    }
}
