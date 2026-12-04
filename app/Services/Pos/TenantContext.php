<?php

namespace App\Services\Pos;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TenantContext
{
    public function company(User $user, mixed $requestedCompanyId = null): Company
    {
        $companyId = $user->isSuperAdmin()
            ? ($requestedCompanyId ?: session('active_company_id') ?: $user->company_id)
            : $user->company_id;

        if (! $companyId && $user->isSuperAdmin()) {
            $firstCompany = Company::query()->where('is_active', true)->first();
            $companyId = $firstCompany?->id;
        }

        if (
            ! $companyId
            || (
                ! $user->isSuperAdmin()
                && $requestedCompanyId !== null
                && (int) $requestedCompanyId !== (int) $user->company_id
            )
        ) {
            throw ValidationException::withMessages([
                'company_id' => 'You cannot access this store.',
            ]);
        }

        /** @var Company $company */
        $company = Company::query()
            ->whereKey($companyId)
            ->where('is_active', true)
            ->firstOrFail();

        if ($user->isSuperAdmin() && $requestedCompanyId) {
            session(['active_company_id' => (int) $company->id]);
        }

        return $company;
    }

    public function branch(Company $company, User $user, mixed $requestedBranchId = null): Branch
    {
        $query = Branch::query()
            ->where('company_id', $company->id)
            ->where('is_active', true);

        // Branch-restricted users (cashier, staff, manager, etc.) can ONLY access their assigned branch
        if ($user->isBranchUser()) {
            if ($user->branch_id) {
                if ($requestedBranchId !== null && (int) $requestedBranchId !== (int) $user->branch_id) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'You cannot access this branch.',
                    ]);
                }

                $userBranch = (clone $query)->whereKey($user->branch_id)->first();
                if ($userBranch) {
                    return $userBranch;
                }
            }

            return $query->where('is_head_office', true)->first()
                ?? $query->firstOrFail();
        }

        // Super Admin & Company Owner can access any branch in this company
        if ($requestedBranchId) {
            return $query->whereKey($requestedBranchId)->firstOrFail();
        }

        $userBranch = $user->branch_id
            ? (clone $query)->whereKey($user->branch_id)->first()
            : null;

        if ($userBranch) {
            return $userBranch;
        }

        return $query->where('is_head_office', true)->first()
            ?? $query->firstOrFail();
    }

    /**
     * Get accessible branches for a user within a company.
     * Super Admin & Store Admin (Company Owner): all active branches of the company.
     * Company User (Branch User): only their assigned branch.
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(Company $company, User $user): Collection
    {
        $query = Branch::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->orderByDesc('is_head_office')
            ->orderBy('name');

        if ($user->isBranchUser() && $user->branch_id) {
            $query->where('id', $user->branch_id);
        }

        return $query->get();
    }
}

