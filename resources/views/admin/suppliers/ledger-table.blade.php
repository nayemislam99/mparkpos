@extends('admin.layouts.dashboard')

@section('title', __('messages.supplier_table_ledger') . ' | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
  .ledger-table th, .ledger-table td {
    vertical-align: middle;
  }
  .ledger-filter-card {
    background-color: var(--cui-tertiary-bg, #f8fafc);
    border: 1px solid var(--cui-border-color, #e2e8f0);
    border-radius: 8px;
  }
  [data-coreui-theme="dark"] .ledger-filter-card {
    background-color: #1e222d !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
  }
  .btn-print {
    background-color: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
  }
  .btn-print:hover {
    background-color: #0f766e;
    color: #ffffff;
  }
  @media print {
    body * {
      visibility: hidden;
    }
    #printable-ledger-table, #printable-ledger-table * {
      visibility: visible;
    }
    #printable-ledger-table {
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
    }
    .no-print {
      display: none !important;
    }
  }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-3" id="printable-ledger-table">
    {{-- Top Title & Print Button (Matching Screenshot 4) --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h4 fw-bold mb-0 text-body">{{ __('messages.supplier_table_ledger') }}</h2>
        <div class="d-flex align-items-center gap-2 no-print">
            <button type="button" onclick="window.print()" class="btn btn-print btn-sm d-inline-flex align-items-center shadow-sm fw-semibold">
                <i class="bi bi-printer me-1"></i> {{ __('messages.print') }}
            </button>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.all_suppliers') }}
            </a>
        </div>
    </div>

    {{-- Filter Bar (Matching Screenshot 4) --}}
    <div class="card ledger-filter-card mb-4 no-print">
        <div class="card-body p-3">
            <form action="{{ route('suppliers.ledger-table') }}" method="GET" class="row g-2 align-items-center">
                {{-- Branch Filter --}}
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1 text-body-secondary">{{ __('messages.branch') }}</label>
                    <select name="branch_id" class="form-select form-select-sm select2">
                        <option value="">{{ __('messages.all_branches') }}</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Supplier Type Filter --}}
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1 text-body-secondary">{{ __('messages.supplier_type') }}</label>
                    <select name="supplier_type" class="form-select form-select-sm select2">
                        <option value="">{{ __('messages.all_suppliers') }}</option>
                        @foreach($supplierTypes as $key => $type)
                            <option value="{{ $key }}" {{ $supplierType === $key ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Search (Name / Phone) --}}
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1 text-body-secondary">{{ __('messages.search') }}</label>
                    <input type="text" name="q" value="{{ $search }}" class="form-control form-select-sm" placeholder="Search Name / Phone...">
                </div>

                {{-- Date Type --}}
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1 text-body-secondary">{{ __('messages.date_type') }}</label>
                    <select name="date_type" class="form-select form-select-sm select2">
                        <option value="all" {{ $dateType === 'all' ? 'selected' : '' }}>{{ __('messages.all_time') }}</option>
                        <option value="today" {{ $dateType === 'today' ? 'selected' : '' }}>{{ __('messages.today') }}</option>
                        <option value="this_month" {{ $dateType === 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') }}</option>
                        <option value="this_year" {{ $dateType === 'this_year' ? 'selected' : '' }}>{{ __('messages.this_year') }}</option>
                    </select>
                </div>

                {{-- Search & Clear Buttons --}}
                <div class="col-12 col-md-2 d-flex gap-2 align-items-end pt-md-3">
                    <button type="submit" class="btn btn-success btn-sm flex-fill fw-semibold text-white">
                        <i class="bi bi-search me-1"></i> {{ __('messages.search') }}
                    </button>
                    <a href="{{ route('suppliers.ledger-table') }}" class="btn btn-secondary btn-sm flex-fill">
                        {{ __('messages.reset') ?? 'Clear' }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Printable Brand Header --}}
    <div class="d-none d-print-block mb-3">
        <h4 class="fw-bold mb-1">{{ config('app.name', 'Micro POS') }} - {{ __('messages.supplier_table_ledger') }}</h4>
        <p class="small text-muted mb-0">Printed on: {{ now()->format('d M Y, h:i A') }}</p>
        <hr class="my-2">
    </div>

    {{-- Ledger Table (Matching Screenshot 4) --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle ledger-table mb-0">
                    <thead class="table-light text-nowrap">
                        <tr>
                            <th scope="col" style="min-width: 200px;">{{ __('messages.supplier_info') }}</th>
                            <th scope="col" class="text-end" style="min-width: 140px;">{{ __('messages.invoice_total') }}</th>
                            <th scope="col" class="text-end" style="min-width: 140px;">{{ __('messages.instant_paid') }}</th>
                            <th scope="col" class="text-end" style="min-width: 140px;">{{ __('messages.others_paid') }}</th>
                            <th scope="col" class="text-end" style="min-width: 140px;">{{ __('messages.return_products') }}</th>
                            <th scope="col" class="text-end" style="min-width: 160px;">{{ __('messages.calculated_balance') }}</th>
                            <th scope="col" class="text-end" style="min-width: 140px;">{{ __('messages.db_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $supplier)
                            <tr>
                                <td>
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="fw-bold text-decoration-none text-body">
                                        {{ $supplier->name }}
                                    </a>
                                    @if($supplier->company_name)
                                        <div class="small text-body-secondary">{{ $supplier->company_name }}</div>
                                    @endif
                                    @if($supplier->phone)
                                        <div class="small font-monospace text-body-secondary">{{ $supplier->phone }}</div>
                                    @endif
                                </td>
                                <td class="text-end font-monospace">
                                    {{ number_format($supplier->invoice_total, 2) }}
                                </td>
                                <td class="text-end font-monospace text-success">
                                    {{ number_format($supplier->instant_paid, 2) }}
                                </td>
                                <td class="text-end font-monospace text-primary">
                                    {{ number_format($supplier->others_paid, 2) }}
                                </td>
                                <td class="text-end font-monospace text-warning">
                                    {{ number_format($supplier->return_products, 2) }}
                                </td>
                                <td class="text-end font-monospace fw-bold {{ $supplier->calculated_balance > 0 ? 'text-danger' : ($supplier->calculated_balance < 0 ? 'text-success' : 'text-body') }}">
                                    {{ number_format($supplier->calculated_balance, 2) }}
                                </td>
                                <td class="text-end font-monospace fw-semibold {{ $supplier->db_balance > 0 ? 'text-danger' : 'text-body-secondary' }}">
                                    {{ number_format($supplier->db_balance, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-body-secondary">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-body-tertiary"></i>
                                    {{ __('messages.no_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold text-nowrap">
                        <tr>
                            <td class="text-uppercase">{{ __('messages.total') ?? 'Total' }}</td>
                            <td class="text-end font-monospace">{{ number_format($totals['invoice_total'], 2) }}</td>
                            <td class="text-end font-monospace text-success">{{ number_format($totals['instant_paid'], 2) }}</td>
                            <td class="text-end font-monospace text-primary">{{ number_format($totals['others_paid'], 2) }}</td>
                            <td class="text-end font-monospace text-warning">{{ number_format($totals['return_products'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">{{ number_format($totals['calculated_balance'], 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($totals['db_balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
