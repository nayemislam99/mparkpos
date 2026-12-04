<?php

return [
    'type' => 'table',
    'table' => 'branches',
    'columns' => [
        'id' => 'branches.id as id',
        'name' => 'branches.name as name',
        'code' => 'branches.code as code',
        'phone' => 'branches.phone as phone',
        'email' => 'branches.email as email',
        'address' => 'branches.address as address',
        'is_head_office' => 'branches.is_head_office as is_head_office',
        'is_active' => 'branches.is_active as is_active',
    ],
    'searchable' => ['name', 'code', 'phone', 'address'],
    'orderable' => ['id', 'name', 'code', 'is_head_office', 'is_active'],
    'default_order' => ['name', 'asc'],
    'company_scope_column' => 'branches.company_id',
    'branch_scope_column' => 'branches.id',
    'soft_delete_column' => 'branches.deleted_at',
    'permissions' => [
        'view' => 'branches.view',
        'export' => 'branches.view',
    ],
    'column_titles' => [
        'id' => 'SI',
        'name' => 'Branch',
        'address' => 'Address',
        'is_active' => 'Status',
    ],
    'filters' => [
        'is_active' => ['type' => 'where', 'column' => 'branches.is_active'],
        'is_head_office' => ['type' => 'where', 'column' => 'branches.is_head_office'],
    ],
    'formatters' => [
        'is_active' => [
            'type' => 'badge',
            'values' => [
                '1' => ['label' => 'Active', 'class' => 'bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill'],
                '0' => ['label' => 'Deactive', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill'],
            ],
        ],
    ],
    'formatter' => function ($row) {
        $name = e($row->name ?? '');
        $phone = ! empty($row->phone) ? '<div class="text-body-secondary small">'.e($row->phone).'</div>' : '';
        $row->branch_display = '<div class="fw-bold text-dark">'.$name.'</div>'.$phone;
        $row->address_display = ! empty($row->address) ? '<span class="text-body-secondary">'.e($row->address).'</span>' : '<span class="text-muted">-</span>';

        $user = auth()->user();
        $actions = '<div class="d-inline-flex gap-1">';
        if ($user?->can('branches.update')) {
            $actions .= '<button type="button" class="btn btn-sm btn-teal text-white px-2 py-1" onclick="openEditBranchModal('.$row->id.')" style="border-radius: 6px;" title="'.__('messages.edit').'"><i class="bi bi-pencil-square"></i></button>';
        }
        if ($user?->can('branches.delete') && empty($row->is_head_office)) {
            $deleteUrl = route('branches.destroy', $row->id);
            $confirmDelete = addslashes(__('messages.confirm_delete_branch', ['name' => $row->name]));
            $actions .= '<form action="'.$deleteUrl.'" method="POST" class="d-inline" onsubmit="return confirm(\''.$confirmDelete.'\');">';
            $actions .= csrf_field();
            $actions .= method_field('DELETE');
            $actions .= '<button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" style="border-radius: 6px;" title="'.__('messages.delete').'"><i class="bi bi-trash"></i></button>';
            $actions .= '</form>';
        }
        $actions .= '</div>';
        $row->actions = $actions;

        return $row;
    },
];
