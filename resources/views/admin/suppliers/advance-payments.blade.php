@extends('admin.layouts.dashboard')

@section('title', __('messages.supplier_advance') . ' | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
  .advance-table th, .advance-table td {
    vertical-align: middle;
  }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-body">{{ __('messages.supplier_advance') }}</h2>
            <div class="text-body-secondary small">
                {{ __('messages.total_supplier_advance') }}: <span class="fw-semibold text-success">৳ {{ number_format($suppliers->sum('advance_balance'), 2) }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('suppliers.ledger-table') }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-journal-text me-1"></i> {{ __('messages.supplier_table_ledger') }}
            </a>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.all_suppliers') }}
            </a>
        </div>
    </div>

    {{-- Suppliers Advance Summary Table --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-transparent border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-body mb-0"><i class="bi bi-wallet2 text-success me-2"></i>Suppliers Advance Balance</h5>
            <form action="{{ route('suppliers.advance-payments') }}" method="GET" class="d-flex" style="max-width: 280px;">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search supplier...">
                <button type="submit" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-search"></i></button>
            </form>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle advance-table mb-0">
                    <thead class="table-light text-nowrap">
                        <tr>
                            <th>SL</th>
                            <th>{{ __('messages.supplier_company_name') }}</th>
                            <th>{{ __('messages.supplier_name') }}</th>
                            <th>{{ __('messages.phone') }}</th>
                            <th class="text-end">{{ __('messages.total_supplier_advance') }}</th>
                            <th class="text-center">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $index => $supplier)
                            <tr>
                                <td class="text-body-secondary">{{ $index + 1 }}</td>
                                <td class="fw-semibold text-body">{{ $supplier->company_name ?: '-' }}</td>
                                <td>
                                    <span class="fw-semibold text-body">{{ $supplier->name }}</span>
                                    <div class="small font-monospace text-body-secondary">{{ $supplier->code }}</div>
                                </td>
                                <td>{{ $supplier->phone ?: '-' }}</td>
                                <td class="text-end fw-bold text-success font-monospace">
                                    {{ number_format($supplier->advance_balance, 2) }}
                                </td>
                                <td class="text-center text-nowrap">
                                    @can('suppliers.pay')
                                    <button type="button" class="btn btn-sm btn-success text-white" data-coreui-toggle="modal" data-coreui-target="#payAdvanceModal{{ $supplier->id }}">
                                        <i class="bi bi-plus-lg me-1"></i> {{ __('messages.advance') }}
                                    </button>
                                    @endcan
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-sm btn-outline-secondary ms-1">
                                        {{ __('messages.ledger') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-body-secondary">
                                    {{ __('messages.no_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Advance Payments History --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
            <h5 class="fw-bold text-body mb-0"><i class="bi bi-clock-history text-primary me-2"></i>{{ __('messages.recent_advance_payments') }}</h5>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-nowrap">
                        <tr>
                            <th>{{ __('messages.date') }}</th>
                            <th>{{ __('messages.supplier_name') }}</th>
                            <th>{{ __('messages.payment_method') }}</th>
                            <th>{{ __('messages.reference_no') }}</th>
                            <th class="text-end">{{ __('messages.advance_given') }}</th>
                            <th>Note</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($advancePayments as $pay)
                            <tr>
                                <td class="text-nowrap">{{ $pay->paid_at->format('d M Y') }}</td>
                                <td>
                                    <span class="fw-semibold text-body">{{ $pay->supplier->name ?? 'Unknown' }}</span>
                                    <div class="small text-body-secondary">{{ $pay->supplier->company_name ?? '' }}</div>
                                </td>
                                <td><span class="badge bg-secondary bg-opacity-10 text-body text-uppercase">{{ $pay->method }}</span></td>
                                <td class="font-monospace small">{{ $pay->reference_no ?: '-' }}</td>
                                <td class="text-end fw-bold text-success font-monospace">{{ number_format($pay->amount, 2) }}</td>
                                <td class="small text-body-secondary">{{ $pay->note ?: '-' }}</td>
                                <td class="small text-body-secondary">{{ $pay->payer->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-body-secondary">
                                    {{ __('messages.no_advance_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $advancePayments->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

{{-- Pay Advance Modals --}}
@foreach($suppliers as $supplier)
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
                            <label class="form-label fw-semibold small">{{ __('messages.amount') }} <span class="text-danger">*</span></label>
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
                            <label class="form-label fw-semibold small">{{ __('messages.date') }}</label>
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
@endsection
