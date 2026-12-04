@extends('admin.layouts.dashboard')

@section('title', $supplier->name . ' - ' . __('messages.ledger') . ' | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
  @media print {
    body * {
      visibility: hidden;
    }
    #printable-ledger, #printable-ledger * {
      visibility: visible;
    }
    #printable-ledger {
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
<div class="container-fluid px-3 px-md-4 py-3" id="printable-ledger">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 no-print">
        <div>
            <h2 class="h4 fw-bold mb-1 text-body">{{ $supplier->name }}</h2>
            <div class="text-body-secondary small">
                {{ $supplier->company_name ?: 'Individual Supplier' }} | 
                <span class="font-monospace fw-semibold">{{ $supplier->code }}</span> | 
                <span>{{ $supplier->phone ?: 'No phone' }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i> {{ __('messages.print') }}
            </button>
            @can('suppliers.update')
            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> {{ __('messages.edit') }}
            </a>
            @endcan
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back_to_list') }}
            </a>
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3">
                <div class="text-body-secondary small text-uppercase fw-semibold">{{ __('messages.invoice_total') }}</div>
                <div class="h4 fw-bold text-body mt-2 mb-0">৳ {{ number_format($supplier->invoice_total, 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3">
                <div class="text-body-secondary small text-uppercase fw-semibold">{{ __('messages.instant_paid') }}</div>
                <div class="h4 fw-bold text-success mt-2 mb-0">৳ {{ number_format($supplier->instant_paid, 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3">
                <div class="text-body-secondary small text-uppercase fw-semibold">{{ __('messages.calculated_balance') }} (Due)</div>
                <div class="h4 fw-bold text-danger mt-2 mb-0">৳ {{ number_format(max(0, $supplier->calculated_balance), 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3">
                <div class="text-body-secondary small text-uppercase fw-semibold">{{ __('messages.advance_balance_label') }}</div>
                <div class="h4 fw-bold text-info mt-2 mb-0">৳ {{ number_format($supplier->advance_balance, 2) }}</div>
            </div>
        </div>
    </div>

    {{-- Printable Summary Header (Visible when printing) --}}
    <div class="d-none d-print-block mb-4">
        <h3 class="fw-bold mb-1">{{ config('app.name', 'Micro POS') }}</h3>
        <h4>Supplier Ledger Statement</h4>
        <p class="mb-0"><strong>Supplier:</strong> {{ $supplier->name }} ({{ $supplier->company_name }}) | Code: {{ $supplier->code }} | Phone: {{ $supplier->phone }}</p>
        <p><strong>Generated At:</strong> {{ now()->format('d M Y, h:i A') }}</p>
        <hr>
    </div>

    {{-- Detailed Ledger Timeline Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
            <h5 class="fw-bold text-body mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Transaction History & Ledger</h5>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light text-nowrap">
                        <tr>
                            <th>{{ __('messages.date') }}</th>
                            <th>Transaction Type</th>
                            <th>Reference</th>
                            <th class="text-end">Debit (Bills)</th>
                            <th class="text-end">Credit (Payments)</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($timeline as $entry)
                            <tr>
                                <td class="text-nowrap">{{ $entry['date'] }}</td>
                                <td>
                                    <span class="badge {{ str_contains($entry['type'], 'Purchase') ? 'bg-primary' : (str_contains($entry['type'], 'Advance') ? 'bg-info' : 'bg-success') }} bg-opacity-10 text-body">
                                        {{ $entry['type'] }}
                                    </span>
                                </td>
                                <td class="font-monospace fw-semibold">{{ $entry['reference'] }}</td>
                                <td class="text-end fw-semibold {{ $entry['debit'] > 0 ? 'text-danger' : 'text-body-secondary' }}">
                                    {{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}
                                </td>
                                <td class="text-end fw-semibold {{ $entry['credit'] > 0 ? 'text-success' : 'text-body-secondary' }}">
                                    {{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}
                                </td>
                                <td class="small text-body-secondary">{{ $entry['note'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-body-secondary">
                                    {{ __('messages.no_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end">Total Calculations:</td>
                            <td class="text-end text-danger">{{ number_format($supplier->invoice_total + ($supplier->opening_balance_type === 'due' ? $supplier->opening_balance : 0), 2) }}</td>
                            <td class="text-end text-success">{{ number_format($supplier->instant_paid + $supplier->others_paid + $supplier->return_products + ($supplier->opening_balance_type === 'advance' ? $supplier->opening_balance : 0), 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
