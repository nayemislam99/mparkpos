@extends('admin.layouts.admin')

@section('title', __('messages.sales_list'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.sales_list') }}</h4>
            <p class="text-muted small mb-0">Overview of all POS terminal customer transactions, invoice receipts, and payments.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('pos.terminal') }}" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-laptop me-1"></i> {{ __('messages.pos_terminal') }}
            </a>
            <a href="{{ route('sales.export-pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Combined PDF
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-receipt-cutoff fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Invoices</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalSalesCount) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-success-subtle text-success p-3 me-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Sales Amount</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalSalesAmount, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-info-subtle text-info p-3 me-3">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Collected</div>
                        <div class="fs-4 fw-bold text-success">{{ number_format($totalPaidAmount, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 {{ $totalDueAmount > 0 ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' }} p-3 me-3">
                        <i class="bi bi-exclamation-circle fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Outstanding Due</div>
                        <div class="fs-4 fw-bold {{ $totalDueAmount > 0 ? 'text-danger' : 'text-dark' }}">{{ number_format($totalDueAmount, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Main Filter & Data Table --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-body p-4">
            {{-- Filter Bar --}}
            <form action="{{ route('sales.index') }}" method="GET" class="mb-4">
                <div class="row g-2 align-items-center">
                    @if(!$isBranchUser)
                        <div class="col-md-2 col-sm-6">
                            <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All Branches</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-2 col-sm-6">
                        <select name="payment_status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $paymentStatus === 'all' ? 'selected' : '' }}>All Status</option>
                            <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ $paymentStatus === 'partial' ? 'selected' : '' }}>Partial Due</option>
                            <option value="unpaid" {{ $paymentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <select name="customer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Customers</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-3">
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}" placeholder="From Date">
                    </div>
                    <div class="col-md-2 col-sm-3">
                        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}" placeholder="To Date">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Search invoice/phone..." value="{{ $search }}">
                            <button class="btn btn-outline-secondary" type="submit" title="Search"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small fw-semibold text-uppercase">
                        <tr>
                            <th class="ps-3" style="width: 50px;">SI</th>
                            <th>{{ __('messages.invoice_number') }}</th>
                            <th>Date & Time</th>
                            <th>{{ __('messages.branch') }}</th>
                            <th>Customer</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">{{ __('messages.grand_total') }}</th>
                            <th class="text-end">{{ __('messages.paid_amount') }}</th>
                            <th class="text-end">{{ __('messages.due_amount') }}</th>
                            <th class="text-center">{{ __('messages.payment_status') }}</th>
                            <th class="text-end pe-3" style="width: 140px;">{{ __('messages.table_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $index => $sale)
                            <tr>
                                <td class="ps-3 fw-semibold text-muted">
                                    {{ $sales->firstItem() ? ($sales->firstItem() + $index) : ($index + 1) }}
                                </td>
                                <td>
                                    <a href="{{ route('sales.show', $sale) }}" class="fw-bold text-primary font-monospace text-decoration-none">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td class="text-secondary small font-monospace">
                                    {{ $sale->sold_at ? $sale->sold_at->format('Y-m-d H:i') : ($sale->created_at ? $sale->created_at->format('Y-m-d H:i') : '—') }}
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $sale->branch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Walk-in Customer') }}</div>
                                    @if($sale->customer_phone || $sale->customer?->phone)
                                        <small class="text-muted font-monospace">{{ $sale->customer_phone ?: $sale->customer?->phone }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-2 py-1">
                                        {{ $sale->items->count() }} items
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-dark font-monospace">
                                    {{ number_format($sale->grand_total, 2) }}
                                </td>
                                <td class="text-end text-success font-monospace">
                                    {{ number_format($sale->paid_total, 2) }}
                                </td>
                                <td class="text-end fw-bold {{ $sale->due_total > 0 ? 'text-danger' : 'text-muted' }} font-monospace">
                                    {{ number_format($sale->due_total, 2) }}
                                </td>
                                <td class="text-center">
                                    @switch($sale->payment_status)
                                        @case('paid')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">Paid</span>
                                            @break
                                        @case('partial')
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill">Partial</span>
                                            @break
                                        @default
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill">Unpaid</span>
                                    @endswitch
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-info px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.view_invoice') }}">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('sales.print', ['sale' => $sale, 'paper' => '80mm']) }}" target="_blank" class="btn btn-sm btn-outline-primary px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.print_receipt') }} (80mm)">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        @if($sale->due_total > 0)
                                            <button type="button" class="btn btn-sm btn-outline-success px-2 py-1" style="border-radius: 6px;" data-bs-toggle="modal" data-bs-target="#payModal{{ $sale->id }}" title="Collect Due Payment">
                                                <i class="bi bi-cash-coin"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            {{-- Payment Modal for Due Sales --}}
                            @if($sale->due_total > 0)
                                <div class="modal fade" id="payModal{{ $sale->id }}" tabindex="-1" aria-labelledby="payModalLabel{{ $sale->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('sales.payment', $sale) }}" method="POST">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title fw-bold" id="payModalLabel{{ $sale->id }}">
                                                        <i class="bi bi-cash-coin me-2 text-success"></i> Collect Due Payment
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3 p-3 bg-light rounded border">
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span class="text-muted">Invoice:</span>
                                                            <strong class="font-monospace">{{ $sale->invoice_number }}</strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span class="text-muted">Customer:</span>
                                                            <strong>{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Walk-in') }}</strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span class="text-muted">Grand Total:</span>
                                                            <span class="font-monospace">{{ number_format($sale->grand_total, 2) }}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <span class="text-muted">Remaining Due:</span>
                                                            <strong class="text-danger font-monospace fs-5">{{ number_format($sale->due_total, 2) }}</strong>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Payment Amount <span class="text-danger">*</span></label>
                                                        <input type="number" step="0.01" min="0.01" max="{{ $sale->due_total }}" name="amount" class="form-control" value="{{ $sale->due_total }}" required>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                                        <select name="method" class="form-select" required>
                                                            <option value="cash">Cash</option>
                                                            <option value="card">Credit / Debit Card</option>
                                                            <option value="mobile_banking">bKash / Nagad / Rocket</option>
                                                            <option value="bank_transfer">Bank Transfer</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Transaction Reference</label>
                                                        <input type="text" name="reference" class="form-control" placeholder="e.g. Card last 4 digits or bKash TrxID">
                                                    </div>

                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold">Note / Remarks</label>
                                                        <textarea name="note" class="form-control" rows="2" placeholder="Optional payment note..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Confirm Payment</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary"></i>
                                    No sales invoices found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sales->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $sales->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
