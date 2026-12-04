<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'email',
        'phone',
        'address',
        'password',
        'type',
        'is_active',
        'force_password_change',
        'created_by',
        'updated_by',
        'deactivated_by',
        'deactivated_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'force_password_change' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->type === 'super_admin';
    }

    public function isStoreAdmin(): bool
    {
        return in_array($this->type, ['store_admin', 'company_admin'], true);
    }

    public function isCompanyOwner(): bool
    {
        return $this->isStoreAdmin();
    }

    public function isBranchUser(): bool
    {
        return ! $this->isSuperAdmin() && ! $this->isStoreAdmin();
    }

    public function canAccessCompany(mixed $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $id = $companyId instanceof Company ? $companyId->id : (int) $companyId;

        return (int) $this->company_id === $id;
    }

    public function canAccessBranch(mixed $branch): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $branchModel = $branch instanceof Branch ? $branch : Branch::find($branch);
        if (! $branchModel) {
            return false;
        }

        if ((int) $this->company_id !== (int) $branchModel->company_id) {
            return false;
        }

        if ($this->isStoreAdmin()) {
            return true;
        }

        return (int) $this->branch_id === (int) $branchModel->id;
    }
}
