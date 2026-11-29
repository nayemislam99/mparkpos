<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CompanyRolePermission;
use App\Models\User;
use App\Services\Pos\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BranchRolePermissionController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
    ) {}

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('roles.view'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));

        // Default system roles
        $rolesConfig = collect(config('access.roles', []))
            ->reject(fn ($config, $key) => $key === 'super_admin');

        // Custom company roles
        $customRoleRecords = CompanyRolePermission::query()
            ->where('company_id', $company->id)
            ->whereNull('branch_id')
            ->get();

        $roleList = [];
        foreach ($rolesConfig as $key => $details) {
            $custom = $customRoleRecords->firstWhere('role', $key);
            $canEdit = $user->isSuperAdmin() || ($key !== 'store_admin' && $user->can('roles.update'));
            $roleList[] = [
                'key' => $key,
                'name' => $details['label'],
                'is_custom' => (bool) $custom,
                'can_edit' => $canEdit,
                'permissions' => $custom?->permissions ?? $details['permissions'],
            ];
        }

        // Add any purely custom roles created for this tenant
        foreach ($customRoleRecords as $custom) {
            if (! $rolesConfig->has($custom->role)) {
                $roleList[] = [
                    'key' => $custom->role,
                    'name' => Str::title(str_replace('_', ' ', $custom->role)),
                    'is_custom' => true,
                    'can_edit' => $user->can('roles.update'),
                    'permissions' => $custom->permissions ?? [],
                ];
            }
        }

        $rolesCount = count($roleList);
        $rawPermissionGroups = config('access.permission_groups', []);

        // Filter permission groups: Company Owner can only assign permissions they themselves hold
        $permissionGroups = [];
        if ($user->isSuperAdmin()) {
            $permissionGroups = $rawPermissionGroups;
        } else {
            foreach ($rawPermissionGroups as $groupKey => $group) {
                $filteredPermissions = [];
                foreach ($group['permissions'] as $pKey => $pLabel) {
                    if ($user->can($pKey)) {
                        $filteredPermissions[$pKey] = $pLabel;
                    }
                }
                if (! empty($filteredPermissions)) {
                    $permissionGroups[$groupKey] = [
                        'label' => $group['label'],
                        'permissions' => $filteredPermissions,
                    ];
                }
            }
        }

        return view('admin.branch_roles.index', compact(
            'company',
            'roleList',
            'rolesCount',
            'permissionGroups'
        ));
    }

    public function storeRole(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('roles.update'), 403);

        $company = $this->tenant->company($user, $request->input('company_id'));

        $validated = $request->validate([
            'role_name' => ['required', 'string', 'max:50'],
        ]);

        $roleKey = Str::slug($validated['role_name'], '_');

        if (in_array($roleKey, ['super_admin', 'store_admin'], true)) {
            abort(422, 'Cannot create a role with a reserved system name.');
        }

        CompanyRolePermission::updateOrCreate(
            [
                'company_id' => $company->id,
                'branch_id' => null,
                'role' => $roleKey,
            ],
            [
                'permissions' => $user->can('dashboard.view') ? ['dashboard.view'] : [],
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Role created successfully.',
                'role' => $roleKey,
            ]);
        }

        return redirect()->route('branch-roles.index')->with('success', 'Role created successfully.');
    }

    public function getPermissions(Request $request, string $role): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('roles.view'), 403);

        if ($role === 'store_admin' && ! $user->isSuperAdmin()) {
            abort(403, 'Only Super Admin can manage Store Admin role permissions.');
        }

        $company = $this->tenant->company($user);

        $custom = CompanyRolePermission::query()
            ->where('company_id', $company->id)
            ->whereNull('branch_id')
            ->where('role', $role)
            ->first();

        $activePermissions = $custom?->permissions
            ?? config("access.roles.{$role}.permissions", ['dashboard.view']);

        return response()->json([
            'role' => $role,
            'permissions' => $activePermissions,
            'is_custom' => (bool) $custom,
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('roles.update'), 403);

        $company = $this->tenant->company($user, $request->input('company_id'));

        $validated = $request->validate([
            'role' => ['required', 'string', 'max:50'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        if (in_array($validated['role'], ['super_admin', 'store_admin'], true) && ! $user->isSuperAdmin()) {
            abort(403, 'Only Super Admin can modify Store Admin permissions.');
        }

        $submittedPermissions = $validated['permissions'] ?? [];

        // If not super admin, restrict permissions to only what the current user possesses
        if (! $user->isSuperAdmin()) {
            $permissions = array_values(array_filter($submittedPermissions, fn ($p) => $user->can($p)));
        } else {
            $permissions = array_values(array_unique($submittedPermissions));
        }

        CompanyRolePermission::updateOrCreate(
            [
                'company_id' => $company->id,
                'branch_id' => null,
                'role' => $validated['role'],
            ],
            [
                'permissions' => $permissions,
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('messages.permissions_saved'),
            ]);
        }

        return redirect()->route('branch-roles.index')->with('success', __('messages.permissions_saved'));
    }

    public function reset(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('roles.update'), 403);

        $role = $request->input('role');
        if ($role === 'store_admin' && ! $user->isSuperAdmin()) {
            abort(403, 'Only Super Admin can reset Store Admin permissions.');
        }

        $company = $this->tenant->company($user, $request->input('company_id'));

        CompanyRolePermission::query()
            ->where('company_id', $company->id)
            ->whereNull('branch_id')
            ->where('role', $role)
            ->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('messages.permissions_reset'),
            ]);
        }

        return redirect()->route('branch-roles.index')->with('success', __('messages.permissions_reset'));
    }
}
