<?php

use App\Models\Branch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

return [
    'type' => 'table',
    'table' => 'companies',
    'columns' => [
        'id' => 'companies.id as id',
        'name' => 'companies.name as name',
        'trade_name' => 'companies.trade_name as trade_name',
        'bin' => 'companies.bin as bin',
        'phone' => 'companies.phone as phone',
        'email' => 'companies.email as email',
        'logo' => 'companies.logo as logo',
        'subscription_plan' => 'companies.subscription_plan as subscription_plan',
        'subscription_status' => 'companies.subscription_status as subscription_status',
        'subscription_ends_at' => 'companies.subscription_ends_at as subscription_ends_at',
        'is_active' => 'companies.is_active as is_active',
        'created_at' => 'companies.created_at as created_at',
    ],
    'searchable' => ['name', 'trade_name', 'bin', 'phone', 'email'],
    'orderable' => ['id', 'name', 'trade_name', 'subscription_ends_at', 'is_active', 'created_at'],
    'default_order' => ['name', 'asc'],
    'soft_delete_column' => 'companies.deleted_at',
    'permissions' => [
        'view' => 'companies.view',
        'export' => 'companies.view',
    ],
    'filters' => [
        'is_active' => ['type' => 'where', 'column' => 'companies.is_active'],
        'subscription_status' => ['type' => 'where', 'column' => 'companies.subscription_status'],
    ],
    'formatter' => function ($row) {
        $activeCompanyId = session('active_company_id');
        $isCurrent = (int) $activeCompanyId === (int) $row->id;

        // 1. Store / Company
        $displayName = e($row->trade_name ?: $row->name);
        $activeBadge = $isCurrent
            ? '<span class="badge bg-success text-white px-2 py-0.5 rounded-pill font-monospace ms-1.5" style="font-size: 0.68rem;"><i class="bi bi-check-circle-fill"></i> ACTIVE</span>'
            : '';

        $subLines = [];
        if ($row->trade_name && $row->trade_name !== $row->name) {
            $subLines[] = '<div class="text-secondary small text-truncate" style="font-size: 0.78rem;">' . e($row->name) . '</div>';
        }
        $metaParts = [];
        if (!empty($row->bin)) {
            $metaParts[] = 'BIN: ' . e($row->bin);
        }
        if (!empty($row->phone)) {
            $metaParts[] = '<i class="bi bi-telephone"></i> ' . e($row->phone);
        }
        if ($metaParts !== []) {
            $subLines[] = '<div class="text-muted small" style="font-size: 0.73rem;">' . implode(' • ', $metaParts) . '</div>';
        }

        $logoHtml = $row->logo
            ? '<img src="' . asset('storage/' . $row->logo) . '" alt="' . $displayName . '" class="rounded-2 border p-1 object-fit-cover shadow-2xs flex-shrink-0" style="width: 38px; height: 38px;">'
            : '<div class="rounded-2 d-flex align-items-center justify-content-center text-white fw-bold shadow-2xs flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.95rem; background: #1f2937;">' . strtoupper(substr($row->trade_name ?: $row->name, 0, 2)) . '</div>';

        $row->store_display = '<div class="d-flex align-items-center gap-2.5">' . $logoHtml . '<div class="overflow-hidden"><div class="d-flex align-items-center"><span class="fw-bold text-dark fs-6 text-truncate">' . $displayName . '</span>' . $activeBadge . '</div>' . implode('', $subLines) . '</div></div>';

        // 2. Owner Details
        $owner = User::where('company_id', $row->id)->whereIn('type', ['store_admin', 'company_admin'])->first();
        if ($owner) {
            $ownerSub = $owner->phone
                ? '<div class="text-muted small" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> ' . e($owner->phone) . '</div>'
                : ($owner->email ? '<div class="text-muted small" style="font-size: 0.75rem;">' . e($owner->email) . '</div>' : '');
            $row->owner_display = '<div><div class="fw-bold text-dark" style="font-size: 0.88rem;">' . e($owner->name) . '</div>' . $ownerSub . '</div>';
        } else {
            $row->owner_display = '<span class="text-muted small">Not assigned</span>';
        }

        // 3. Branches
        $branchesCount = Branch::where('company_id', $row->id)->count();
        $row->branches_display = '<span class="badge bg-light text-dark border px-2.5 py-1.5 rounded-pill fw-semibold" style="font-size: 0.78rem;"><i class="bi bi-shop text-primary me-1"></i> ' . $branchesCount . ' ' . Str::plural('Branch', $branchesCount) . '</span>';

        // 4. Plan
        $planName = ucfirst(e($row->subscription_plan ?: 'Standard'));
        $row->plan_display = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.78rem;">' . $planName . '</span>';

        // 5. Days Left (Dedicated column as requested)
        $endsAt = $row->subscription_ends_at ? Carbon::parse($row->subscription_ends_at) : null;
        if (! $endsAt) {
            $row->days_left_display = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold" style="font-size: 0.78rem;"><i class="bi bi-infinity me-1"></i> Lifetime</span>';
        } else {
            $now = now()->startOfDay();
            $target = $endsAt->copy()->startOfDay();
            $daysRemaining = (int) $now->diffInDays($target, false);

            if ($daysRemaining < 0) {
                $daysAgo = abs($daysRemaining);
                $row->days_left_display = '<div><span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 rounded-pill fw-bold" style="font-size: 0.78rem;"><i class="bi bi-exclamation-octagon me-1"></i> Expired</span><div class="text-danger small mt-0.5" style="font-size: 0.72rem;">' . $daysAgo . ' ' . Str::plural('day', $daysAgo) . ' ago</div></div>';
            } elseif ($daysRemaining === 0) {
                $row->days_left_display = '<div><span class="badge bg-danger text-white px-2.5 py-1 rounded-pill fw-bold" style="font-size: 0.78rem;"><i class="bi bi-clock-history me-1"></i> Ends Today</span></div>';
            } elseif ($daysRemaining <= 30) {
                $row->days_left_display = '<div><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 rounded-pill fw-bold font-monospace" style="font-size: 0.8rem;"><i class="bi bi-hourglass-split me-1"></i> ' . $daysRemaining . ' ' . Str::plural('day', $daysRemaining) . '</span><div class="text-muted small mt-0.5" style="font-size: 0.72rem;">Exp: ' . $endsAt->format('d M, Y') . '</div></div>';
            } else {
                $row->days_left_display = '<div><span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold font-monospace" style="font-size: 0.8rem;"><i class="bi bi-calendar-check me-1"></i> ' . $daysRemaining . ' Days</span><div class="text-muted small mt-0.5" style="font-size: 0.72rem;">Exp: ' . $endsAt->format('d M, Y') . '</div></div>';
            }
        }

        // 6. Status switch
        $checked = $row->is_active ? 'checked' : '';
        $statusText = $row->is_active ? 'Active' : 'Inactive';
        $statusClass = $row->is_active ? 'text-success' : 'text-danger';
        $row->status_display = '<div class="d-flex flex-column align-items-center justify-content-center" style="min-width: 75px;">' .
            '<label class="pos-toggle-switch mb-1" title="Click to Toggle Active / Inactive">' .
            '<input class="status-toggle-switch" type="checkbox" data-company-id="' . $row->id . '" data-company-name="' . $displayName . '" ' . $checked . '>' .
            '<span class="pos-toggle-slider"></span>' .
            '</label>' .
            '<span class="fw-bold status-label-' . $row->id . ' ' . $statusClass . '" style="font-size: 0.72rem; letter-spacing: 0.3px;">' . $statusText . '</span>' .
            '</div>';

        // 7. Actions
        $switchBtn = $isCurrent
            ? '<a href="' . route('dashboard.index') . '" class="btn btn-sm btn-success fw-bold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 shadow-2xs" style="border-radius: 6px; font-size: 0.78rem;"><i class="bi bi-check2-circle"></i> Current</a>'
            : '<a href="' . route('tenants.switch', $row->id) . '" class="btn btn-sm btn-teal fw-bold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 shadow-2xs" style="border-radius: 6px; font-size: 0.78rem;" title="Switch to this store"><i class="bi bi-box-arrow-in-right"></i> Work Here</a>';

        $editBtn = '<a href="' . route('companies.edit', $row->id) . '" class="btn btn-sm btn-outline-secondary p-1.5 d-inline-flex align-items-center justify-content-center ms-1" style="border-radius: 6px; width: 32px; height: 32px;" title="Edit Store Details"><i class="bi bi-pencil"></i></a>';

        $row->actions = '<div class="d-inline-flex align-items-center">' . $switchBtn . $editBtn . '</div>';

        return $row;
    },
];
