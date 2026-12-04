<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    /**
     * Display a listing of all companies/tenants.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can access company management.');

        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Company::query()
            ->withCount(['branches', 'users', 'products'])
            ->with(['headOfficeBranch', 'owner'])
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'expiring', function ($q): void {
                $q->where('is_active', true)
                    ->whereNotNull('subscription_ends_at')
                    ->whereBetween('subscription_ends_at', [now()->startOfDay(), now()->addDays(30)->endOfDay()]);
            })
            ->when($status === 'expired', function ($q): void {
                $q->whereNotNull('subscription_ends_at')
                    ->where('subscription_ends_at', '<', now()->startOfDay());
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('trade_name', 'like', "%{$search}%")
                        ->orWhere('bin', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id');

        $companies = $query->paginate(12)->withQueryString();

        $allCompanies = Company::all();
        $stats = [
            'total' => $allCompanies->count(),
            'active' => $allCompanies->where('is_active', true)->count(),
            'total_branches' => Branch::count(),
            'expiring_soon' => $allCompanies->filter(function ($c) {
                return $c->is_active && $c->subscription_ends_at && $c->subscription_ends_at->isFuture() && $c->subscription_ends_at->diffInDays(now()) <= 30;
            })->count(),
            'expired' => $allCompanies->filter(function ($c) {
                return $c->subscription_ends_at && $c->subscription_ends_at->isPast();
            })->count(),
        ];

        $currentCompanyId = session('active_company_id') ?: $user->company_id;

        return view('admin.companies.index', compact(
            'companies',
            'stats',
            'status',
            'search',
            'currentCompanyId'
        ));
    }

    /**
     * Show the form for creating a new company.
     */
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can create companies.');

        $plans = [
            'Trial' => 'Trial (14 Days)',
            'Starter' => 'Starter Plan',
            'Standard' => 'Standard Plan',
            'Premium' => 'Premium Plan',
            'Enterprise' => 'Enterprise Plan',
        ];

        $statuses = [
            'active' => 'Active',
            'trial' => 'Trial',
            'expired' => 'Expired',
            'suspended' => 'Suspended',
        ];

        $businessTypes = [
            'trading' => 'Retail & Trading',
            'wholesale' => 'Wholesale & Distribution',
            'manufacturing' => 'Manufacturing',
            'service' => 'Service',
            'mixed' => 'Mixed / Other',
        ];

        return view('admin.companies.create', compact('plans', 'statuses', 'businessTypes'));
    }

    /**
     * Store a newly created company in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can create companies.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'bin' => ['required', 'string', 'max:50', 'unique:companies,bin'],
            'tin' => ['nullable', 'string', 'max:50'],
            'business_type' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'subscription_plan' => ['required', 'string', 'max:50'],
            'subscription_status' => ['required', 'string', Rule::in(['active', 'trial', 'expired', 'suspended'])],
            'subscription_starts_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'max_branches' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'is_active' => ['nullable'],
            // Quick setup options
            'create_head_office' => ['nullable'],
            'head_office_name' => ['nullable', 'string', 'max:190'],
            'create_owner' => ['nullable'],
            'owner_name' => ['nullable', 'required_if:create_owner,1', 'string', 'max:255'],
            'owner_email' => ['nullable', 'required_if:create_owner,1', 'email', 'max:255'],
            'owner_password' => ['nullable', 'required_if:create_owner,1', 'string', 'min:6'],
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('companies', 'public');
        }

        $company = DB::transaction(function () use ($validated, $user, $logoPath, $request) {
            $company = Company::create([
                'name' => trim($validated['name']),
                'trade_name' => ! empty($validated['trade_name']) ? trim($validated['trade_name']) : null,
                'bin' => strtoupper(trim($validated['bin'])),
                'tin' => ! empty($validated['tin']) ? trim($validated['tin']) : null,
                'business_type' => $validated['business_type'] ?? 'trading',
                'subscription_plan' => $validated['subscription_plan'],
                'subscription_status' => $validated['subscription_status'],
                'subscription_starts_at' => ! empty($validated['subscription_starts_at']) ? Carbon::parse($validated['subscription_starts_at']) : now(),
                'subscription_ends_at' => ! empty($validated['subscription_ends_at']) ? Carbon::parse($validated['subscription_ends_at']) : now()->addYear(),
                'max_branches' => ! empty($validated['max_branches']) ? (int) $validated['max_branches'] : 5,
                'max_users' => ! empty($validated['max_users']) ? (int) $validated['max_users'] : 20,
                'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'logo' => $logoPath,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'created_by' => $user->id,
            ]);

            $headOffice = null;
            // Create default Head Office Branch if requested
            if ($request->boolean('create_head_office', true)) {
                $branchName = ! empty($validated['head_office_name'])
                    ? trim($validated['head_office_name'])
                    : ($company->trade_name ?: $company->name) . ' - Main Branch';

                $headOffice = Branch::create([
                    'company_id' => $company->id,
                    'name' => $branchName,
                    'code' => 'HO-01',
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'address' => $company->address,
                    'is_head_office' => true,
                    'is_active' => true,
                    'created_by' => $user->id,
                ]);
            }

            // Create initial Store Admin user if requested
            if ($request->boolean('create_owner') && ! empty($validated['owner_email'])) {
                User::create([
                    'company_id' => $company->id,
                    'branch_id' => $headOffice?->id,
                    'name' => $validated['owner_name'],
                    'email' => strtolower(trim($validated['owner_email'])),
                    'password' => Hash::make($validated['owner_password']),
                    'type' => 'store_admin',
                    'phone' => $company->phone,
                    'is_active' => true,
                    'created_by' => $user->id,
                ]);
            }

            return $company;
        });

        return redirect()->route('companies.index')->with('success', "Company '{$company->name}' created successfully with initial configuration!");
    }

    /**
     * Show the form for editing the specified company.
     */
    public function edit(Company $company, Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can edit companies.');

        $plans = [
            'Trial' => 'Trial (14 Days)',
            'Starter' => 'Starter Plan',
            'Standard' => 'Standard Plan',
            'Premium' => 'Premium Plan',
            'Enterprise' => 'Enterprise Plan',
        ];

        $statuses = [
            'active' => 'Active',
            'trial' => 'Trial',
            'expired' => 'Expired',
            'suspended' => 'Suspended',
        ];

        $businessTypes = [
            'trading' => 'Retail & Trading',
            'wholesale' => 'Wholesale & Distribution',
            'manufacturing' => 'Manufacturing',
            'service' => 'Service',
            'mixed' => 'Mixed / Other',
        ];

        return view('admin.companies.edit', compact('company', 'plans', 'statuses', 'businessTypes'));
    }

    /**
     * Update the specified company in storage.
     */
    public function update(Request $request, Company $company): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can update companies.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'bin' => [
                'required',
                'string',
                'max:50',
                Rule::unique('companies', 'bin')->ignore($company->id),
            ],
            'tin' => ['nullable', 'string', 'max:50'],
            'business_type' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'subscription_plan' => ['required', 'string', 'max:50'],
            'subscription_status' => ['required', 'string', Rule::in(['active', 'trial', 'expired', 'suspended'])],
            'subscription_starts_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'max_branches' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'is_active' => ['nullable'],
        ]);

        $logoPath = $company->logo;
        if ($request->hasFile('logo')) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('companies', 'public');
        }

        $company->update([
            'name' => trim($validated['name']),
            'trade_name' => ! empty($validated['trade_name']) ? trim($validated['trade_name']) : null,
            'bin' => strtoupper(trim($validated['bin'])),
            'tin' => ! empty($validated['tin']) ? trim($validated['tin']) : null,
            'business_type' => $validated['business_type'] ?? 'trading',
            'subscription_plan' => $validated['subscription_plan'],
            'subscription_status' => $validated['subscription_status'],
            'subscription_starts_at' => ! empty($validated['subscription_starts_at']) ? Carbon::parse($validated['subscription_starts_at']) : null,
            'subscription_ends_at' => ! empty($validated['subscription_ends_at']) ? Carbon::parse($validated['subscription_ends_at']) : null,
            'max_branches' => ! empty($validated['max_branches']) ? (int) $validated['max_branches'] : 5,
            'max_users' => ! empty($validated['max_users']) ? (int) $validated['max_users'] : 20,
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'logo' => $logoPath,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
            'updated_by' => $user->id,
        ]);

        return redirect()->route('companies.index')->with('success', "Company '{$company->name}' updated successfully.");
    }

    /**
     * Toggle company active status.
     */
    public function toggleStatus(Company $company, Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can toggle company status.');

        $newStatus = ! $company->is_active;
        $company->update([
            'is_active' => $newStatus,
            'deactivated_at' => $newStatus ? null : now(),
            'deactivated_by' => $newStatus ? null : $user->id,
        ]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => $newStatus,
                'message' => "Company '{$company->name}' has been {$statusText}.",
            ]);
        }

        return back()->with('success', "Company '{$company->name}' has been {$statusText}.");
    }

    /**
     * Switch active company context for Super Admin.
     */
    public function switchTenant(Company $company, Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can switch company tenant.');

        session(['active_company_id' => $company->id]);
        $displayName = $company->trade_name ?: $company->name;

        return redirect()->route('dashboard.index')->with('success', "Switched to '{$displayName}'. You are now operating inside this store.");
    }

    /**
     * Reset active company context back to master Super Admin view.
     */
    public function resetTenant(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Only Super Admin can reset tenant context.');

        session()->forget('active_company_id');

        return redirect()->route('dashboard.index')->with('success', 'Returned to Master Super Admin view (All Stores).');
    }
}
