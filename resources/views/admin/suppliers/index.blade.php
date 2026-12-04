@extends('admin.layouts.dashboard')

@section('title', __('messages.product_suppliers') . ' | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
  .supplier-table th, .supplier-table td {
    vertical-align: middle;
  }
  .supplier-table th {
    font-size: 0.825rem;
    font-weight: 600;
    letter-spacing: 0.02em;
    color: var(--cui-body-color, #374151);
    background-color: var(--cui-tertiary-bg, #f8fafc) !important;
    border-bottom: 2px solid var(--cui-border-color, #e5e7eb) !important;
    padding: 0.75rem 0.85rem;
  }
  .supplier-table td {
    padding: 0.75rem 0.85rem;
    font-size: 0.875rem;
  }
  .supplier-table td.text-nowrap, .supplier-table th.text-nowrap {
    white-space: nowrap !important;
  }
  .btn-download {
    background-color: #0ea5e9;
    border-color: #0ea5e9;
    color: #ffffff;
    font-weight: 500;
  }
  .btn-download:hover {
    background-color: #0284c7;
    border-color: #0284c7;
    color: #ffffff;
  }
  .btn-bulk {
    background-color: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
    font-weight: 500;
  }
  .btn-bulk:hover {
    background-color: #0f766e;
    border-color: #0f766e;
    color: #ffffff;
  }
  .btn-types {
    background-color: #0891b2;
    border-color: #0891b2;
    color: #ffffff;
    font-weight: 500;
  }
  .btn-types:hover {
    background-color: #0e7490;
    border-color: #0e7490;
    color: #ffffff;
  }
  .btn-add-supplier {
    background-color: #10b981;
    border-color: #10b981;
    color: #ffffff;
    font-weight: 600;
  }
  .btn-add-supplier:hover {
    background-color: #059669;
    border-color: #059669;
    color: #ffffff;
  }
  .nav-pills-status .nav-link {
    font-weight: 600;
    padding: 0.45rem 1.4rem;
    border-radius: 6px;
    color: var(--cui-body-color, #4b5563);
    border: 1px solid var(--cui-border-color, #e5e7eb);
    background: transparent;
    font-size: 0.875rem;
    transition: all 0.15s ease-in-out;
  }
  .nav-pills-status .nav-link:hover {
    background-color: var(--cui-tertiary-bg, #f1f5f9);
  }
  .nav-pills-status .nav-link.active {
    background-color: #0f766e !important;
    color: #ffffff !important;
    border-color: #0f766e !important;
  }
  [data-coreui-theme="dark"] .nav-pills-status .nav-link {
    color: #94a3b8;
    border-color: rgba(255, 255, 255, 0.12);
  }
  [data-coreui-theme="dark"] .nav-pills-status .nav-link.active {
    background-color: #0f766e !important;
    color: #ffffff !important;
  }
  .action-btn-group .btn {
    padding: 0.25rem 0.65rem;
    font-size: 0.8125rem;
    font-weight: 500;
    border-radius: 4px;
    margin-right: 3px;
  }
  .btn-deactivate {
    background-color: #10b981;
    border-color: #10b981;
    color: #ffffff;
  }
  .btn-deactivate:hover {
    background-color: #059669;
    color: #ffffff;
  }
  .btn-activate {
    background-color: #64748b;
    border-color: #64748b;
    color: #ffffff;
  }
  .btn-activate:hover {
    background-color: #475569;
    color: #ffffff;
  }
  .btn-edit-action {
    background-color: #6366f1;
    border-color: #6366f1;
    color: #ffffff;
  }
  .btn-edit-action:hover {
    background-color: #4f46e5;
    color: #ffffff;
  }
  .btn-ledger-action {
    background-color: #f97316;
    border-color: #f97316;
    color: #ffffff;
  }
  .btn-ledger-action:hover {
    background-color: #ea580c;
    color: #ffffff;
  }
  .btn-pay-action {
    background-color: #0ea5e9;
    border-color: #0ea5e9;
    color: #ffffff;
  }
  .btn-pay-action:hover {
    background-color: #0284c7;
    color: #ffffff;
  }
  .btn-advance-action {
    background-color: #8b5cf6;
    border-color: #8b5cf6;
    color: #ffffff;
  }
  .btn-advance-action:hover {
    background-color: #7c3aed;
    color: #ffffff;
  }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    {{-- Header & Top Action Buttons (Matching Screenshot 1 & 2) --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h2 class="h4 fw-bold mb-0 text-body">{{ __('messages.product_suppliers') }}</h2>
            @if($stats['total'] > 0)
                <span class="badge bg-secondary-subtle text-body border px-2 py-1 small fw-normal ms-1">
                    {{ __('messages.total_suppliers') }}: <strong>{{ $stats['total'] }}</strong>
                </span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small fw-normal">
                    {{ __('messages.active') }}: <strong>{{ $stats['active'] }}</strong>
                </span>
                @if($stats['total_due'] > 0)
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 small fw-normal">
                        {{ __('messages.total_supplier_due') }}: <strong>৳ {{ number_format($stats['total_due'], 2) }}</strong>
                    </span>
                @endif
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('suppliers.export.pdf', request()->query()) }}" target="_blank" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Combined PDF
            </a>
            <a href="{{ route('suppliers.export.csv') }}" class="btn btn-download btn-sm d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-download me-1"></i> {{ __('messages.download_exist_supplier') }}
            </a>
            <a href="{{ route('suppliers.sample.csv') }}" class="btn btn-download btn-sm d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> {{ __('messages.download_demo_csv') }}
            </a>
            <button type="button" class="btn btn-bulk btn-sm d-inline-flex align-items-center shadow-sm" data-coreui-toggle="modal" data-coreui-target="#bulkUploadModal">
                <i class="bi bi-cloud-arrow-up me-1"></i> {{ __('messages.bulk_upload') }}
            </button>
            <a href="{{ route('suppliers.ledger-table') }}" class="btn btn-types btn-sm d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-journal-text me-1"></i> {{ __('messages.supplier_table_ledger') }}
            </a>
            @can('suppliers.create')
            <a href="{{ route('suppliers.create') }}" class="btn btn-add-supplier btn-sm d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> {{ __('messages.add_new_supplier') }}
            </a>
            @endcan
        </div>
    </div>

    {{-- Main Card --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-3 p-md-4">
            {{-- Tabs row --}}
            <div class="mb-3">
                <ul class="nav nav-pills-status gap-2">
                    <li class="nav-item">
                        <a class="nav-link {{ $status === 'active' || is_null($status) ? 'active' : '' }}" href="{{ route('suppliers.index', ['status' => 'active', 'q' => $search, 'per_page' => $perPage]) }}">
                            {{ __('messages.active') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $status === 'deactive' ? 'active' : '' }}" href="{{ route('suppliers.index', ['status' => 'deactive', 'q' => $search, 'per_page' => $perPage]) }}">
                            {{ __('messages.deactive') }}
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Controls Toolbar (DataTables-style layout: Show entries on left, Search on right) --}}
            <form action="{{ route('suppliers.index') }}" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif

                <div class="d-flex align-items-center gap-2">
                    <label class="small text-body-secondary text-nowrap mb-0">{{ __('messages.show') }}</label>
                    <select name="per_page" class="form-select form-select-sm no-select2" style="width: 75px;" onchange="this.form.submit()">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span class="small text-body-secondary text-nowrap">{{ __('messages.entries') }}</span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label class="small text-body-secondary fw-semibold text-nowrap mb-0">{{ __('messages.search') }}:</label>
                    <div class="input-group input-group-sm" style="min-width: 240px;">
                        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('messages.search') }}..." aria-label="Search">
                        <button class="btn btn-outline-secondary" type="submit" title="{{ __('messages.search') }}">
                            <i class="bi bi-search"></i>
                        </button>
                        @if($search !== '')
                            <a href="{{ route('suppliers.index', ['status' => $status]) }}" class="btn btn-outline-secondary" title="{{ __('messages.reset') }}">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle supplier-table mb-0 border">
                    <thead class="table-light text-nowrap">
                        <tr>
                            <th scope="col" style="width: 50px;">{{ __('messages.sl') }}</th>
                            <th scope="col">{{ __('messages.supplier_company_name') }}</th>
                            <th scope="col">{{ __('messages.supplier_name') }}</th>
                            <th scope="col">{{ __('messages.code') }}</th>
                            <th scope="col">{{ __('messages.phone') }}</th>
                            <th scope="col">{{ __('messages.address') }}</th>
                            <th scope="col" class="text-end">{{ __('messages.balance') }}</th>
                            <th scope="col" class="text-center" style="min-width: 280px;">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $index => $supplier)
                            <tr>
                                <td class="text-body-secondary">{{ $suppliers->firstItem() + $index }}</td>
                                <td class="fw-semibold text-body">{{ $supplier->company_name ?: '-' }}</td>
                                <td>
                                    <span class="fw-semibold text-body">{{ $supplier->name }}</span>
                                    <div class="small text-body-secondary">{{ ucfirst($supplier->supplier_type) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 text-body font-monospace">{{ $supplier->code }}</span>
                                </td>
                                <td>{{ $supplier->phone ?: '-' }}</td>
                                <td>{{ Str::limit($supplier->address, 30) ?: '-' }}</td>
                                <td class="text-end fw-bold {{ $supplier->calculated_balance > 0 ? 'text-danger' : ($supplier->advance_balance > 0 ? 'text-success' : 'text-body') }}">
                                    @if($supplier->calculated_balance > 0)
                                        {{ number_format($supplier->calculated_balance, 2) }}
                                        <div class="small text-danger fw-normal">({{ __('messages.due') }})</div>
                                    @elseif($supplier->advance_balance > 0)
                                        {{ number_format($supplier->advance_balance, 2) }}
                                        <div class="small text-success fw-normal">({{ __('messages.advance') }})</div>
                                    @else
                                        0.00
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="action-btn-group d-inline-flex align-items-center gap-1">
                                        {{-- Toggle Status --}}
                                        @can('suppliers.update')
                                        <form action="{{ route('suppliers.toggle', $supplier) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $supplier->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} px-2 py-1" style="border-radius: 6px;" title="{{ $supplier->is_active ? __('messages.deactivate') : __('messages.activate') }}">
                                                <i class="bi {{ $supplier->is_active ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                            </button>
                                        </form>
                                        @endcan

                                        {{-- Edit --}}
                                        @can('suppliers.update')
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-primary px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.edit') }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        @endcan

                                        {{-- Ledger --}}
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-sm btn-outline-secondary px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.ledger') }}">
                                            <i class="bi bi-journal-text"></i>
                                        </a>

                                        {{-- Pay Due --}}
                                        @can('suppliers.pay')
                                        <button type="button" class="btn btn-sm btn-outline-info px-2 py-1" style="border-radius: 6px;" data-coreui-toggle="modal" data-coreui-target="#payDueModal{{ $supplier->id }}" title="{{ __('messages.pay_due') }}">
                                            <i class="bi bi-cash-stack"></i>
                                        </button>
                                        @endcan

                                        {{-- Advance --}}
                                        @can('suppliers.pay')
                                        <button type="button" class="btn btn-sm btn-outline-purple px-2 py-1" style="border-radius: 6px;" data-coreui-toggle="modal" data-coreui-target="#payAdvanceModal{{ $supplier->id }}" title="{{ __('messages.advance') }}">
                                            <i class="bi bi-wallet2"></i>
                                        </button>
                                        @endcan

                                        {{-- Delete --}}
                                        @can('suppliers.delete')
                                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ addslashes(__('messages.confirm_delete', ['name' => $supplier->name])) }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.delete') }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-body-secondary">
                                    <div class="mb-2">
                                        <i class="bi bi-inbox fs-1 text-secondary opacity-50"></i>
                                    </div>
                                    <p class="mb-0 fw-medium">{{ __('messages.no_records') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-body-secondary">
                    @if($suppliers->total() > 0)
                        {{ __('messages.showing') }} {{ $suppliers->firstItem() }} {{ __('messages.to') }} {{ $suppliers->lastItem() }} {{ __('messages.of') }} {{ $suppliers->total() }} {{ __('messages.entries') }}
                    @endif
                </div>
                <div>
                    {{ $suppliers->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Pay Due & Pay Advance Modals for each Supplier --}}
@foreach($suppliers as $supplier)
    {{-- Pay Due Modal --}}
    <div class="modal fade" id="payDueModal{{ $supplier->id }}" tabindex="-1" aria-labelledby="payDueModalLabel{{ $supplier->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('suppliers.pay-due', $supplier) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="payDueModalLabel{{ $supplier->id }}">
                            <i class="bi bi-cash-stack text-primary me-2"></i>{{ __('messages.pay_due') }} - {{ $supplier->name }}
                        </h5>
                        <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info py-2 small mb-3">
                            <div class="d-flex justify-content-between">
                                <span>{{ __('messages.total_due_payable') }}:</span>
                                <strong class="text-danger">৳ {{ number_format(max(0, $supplier->calculated_balance), 2) }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.amount') ?? 'Amount' }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">৳</span>
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ max(0, $supplier->calculated_balance) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.payment_method') }} <span class="text-danger">*</span></label>
                            <select name="method" class="form-select select2" required>
                                <option value="cash">{{ __('messages.method_cash') }}</option>
                                <option value="bank">{{ __('messages.method_bank') }}</option>
                                <option value="mobile_banking">bKash / Nagad / Rocket</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.reference_no') }}</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="Trx ID / Cheque No">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.date') ?? 'Date' }}</label>
                            <input type="date" name="paid_at" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold small">{{ __('messages.notes_label') }}</label>
                            <textarea name="note" rows="2" class="form-control" placeholder="Payment remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-coreui-dismiss="modal">{{ __('messages.close') }}</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> {{ __('messages.confirm_collection') ?? 'Confirm Payment' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Pay Advance Modal --}}
    <div class="modal fade" id="payAdvanceModal{{ $supplier->id }}" tabindex="-1" aria-labelledby="payAdvanceModalLabel{{ $supplier->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('suppliers.pay-advance', $supplier) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="payAdvanceModalLabel{{ $supplier->id }}">
                            <i class="bi bi-wallet2 text-success me-2"></i>{{ __('messages.advance') }} - {{ $supplier->name }}
                        </h5>
                        <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-success py-2 small mb-3">
                            <div class="d-flex justify-content-between">
                                <span>{{ __('messages.total_supplier_advance') }}:</span>
                                <strong class="text-success">৳ {{ number_format($supplier->advance_balance, 2) }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.amount') ?? 'Amount' }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">৳</span>
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.payment_method') }} <span class="text-danger">*</span></label>
                            <select name="method" class="form-select select2" required>
                                <option value="cash">{{ __('messages.method_cash') }}</option>
                                <option value="bank">{{ __('messages.method_bank') }}</option>
                                <option value="mobile_banking">bKash / Nagad / Rocket</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.reference_no') }}</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="Trx ID / Cheque No">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">{{ __('messages.date') ?? 'Date' }}</label>
                            <input type="date" name="paid_at" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold small">{{ __('messages.notes_label') }}</label>
                            <textarea name="note" rows="2" class="form-control" placeholder="Advance remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-coreui-dismiss="modal">{{ __('messages.close') }}</button>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold text-white">
                            <i class="bi bi-check-circle me-1"></i> {{ __('messages.confirm_collection') ?? 'Record Advance' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- Bulk Upload Modal --}}
<div class="modal fade" id="bulkUploadModal" tabindex="-1" aria-labelledby="bulkUploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('suppliers.import.csv') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="bulkUploadModalLabel">
                        <i class="bi bi-cloud-arrow-up text-primary me-2"></i>{{ __('messages.bulk_upload') }}
                    </h5>
                    <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-body-secondary mb-3">
                        Upload a CSV file containing supplier details. You can download the demo template to format your data accurately.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Select CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                    </div>
                    <div class="p-3 bg-body-tertiary rounded small">
                        <strong>Expected Headers:</strong><br>
                        <code>name, company_name, code, phone, email, address, city, supplier_type, opening_balance, opening_balance_type, due_limit</code>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="{{ route('suppliers.sample.csv') }}" class="btn btn-outline-secondary btn-sm me-auto">
                        <i class="bi bi-download me-1"></i> {{ __('messages.download_demo_csv') }}
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-coreui-dismiss="modal">{{ __('messages.close') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-upload me-1"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
