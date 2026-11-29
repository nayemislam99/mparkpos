@extends('admin.layouts.admin')

@section('title', __('messages.returns'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.returns') }}</h4>
            <p class="text-muted small mb-0">Manage customer POS return refunds and supplier purchase returns with stock balance updates.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#customerReturnModal">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Customer Return
            </button>
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#supplierReturnModal">
                <i class="bi bi-arrow-repeat me-1"></i> Supplier Return
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-arrow-counterclockwise fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Customer Returns</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($customerReturns->total()) }}</div>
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
                        <div class="text-muted small fw-medium">Customer Refund Total</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalCustomerRefunds, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-danger-subtle text-danger p-3 me-3">
                        <i class="bi bi-arrow-repeat fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Supplier Returns</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($supplierReturns->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-warning-subtle text-warning p-3 me-3">
                        <i class="bi bi-file-earmark-diff fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Supplier Return Total</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalSupplierReturns, 2) }}</div>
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

    {{-- Tabs --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-header bg-white border-bottom pt-3 pb-0 px-4">
            <ul class="nav nav-tabs card-header-tabs" id="returnTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold {{ $activeTab === 'customer' ? 'active text-primary' : 'text-secondary' }}" id="customer-tab" data-bs-toggle="tab" data-bs-target="#customer-tab-pane" type="button" role="tab">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Customer Sales Returns ({{ $customerReturns->total() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold {{ $activeTab === 'supplier' ? 'active text-primary' : 'text-secondary' }}" id="supplier-tab" data-bs-toggle="tab" data-bs-target="#supplier-tab-pane" type="button" role="tab">
                        <i class="bi bi-arrow-repeat me-1"></i> Supplier Purchase Returns ({{ $supplierReturns->total() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="returnTabsContent">
                {{-- Tab 1: Customer Returns --}}
                <div class="tab-pane fade {{ $activeTab === 'customer' ? 'show active' : '' }}" id="customer-tab-pane" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small fw-semibold text-uppercase">
                                <tr>
                                    <th class="ps-3" style="width: 50px;">SI</th>
                                    <th>Date</th>
                                    <th>{{ __('messages.branch') }}</th>
                                    <th>Customer / Invoice</th>
                                    <th>{{ __('messages.table_product') }}</th>
                                    <th class="text-end">Return Qty</th>
                                    <th class="text-end">Refund Amount</th>
                                    <th>{{ __('messages.reason') }}</th>
                                    <th class="pe-3">Handled By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customerReturns as $index => $cr)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-muted">
                                            {{ $customerReturns->firstItem() ? ($customerReturns->firstItem() + $index) : ($index + 1) }}
                                        </td>
                                        <td class="text-secondary small font-monospace">
                                            {{ $cr->return_date ? $cr->return_date->format('Y-m-d') : '—' }}
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                                {{ $cr->branch?->name ?: '—' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $cr->customer?->name ?: 'Walk-in Customer' }}</div>
                                            @if($cr->sale)
                                                <small class="text-primary font-monospace">Inv: {{ $cr->sale->invoice_number }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold text-body">{{ $cr->product?->name ?: '—' }}</div>
                                            <small class="text-secondary font-monospace">SKU: {{ $cr->product?->sku ?: '—' }}</small>
                                        </td>
                                        <td class="text-end fw-bold text-success font-monospace">
                                            +{{ number_format($cr->quantity, 2) }} {{ $cr->product?->unitType?->name ?: 'pcs' }}
                                        </td>
                                        <td class="text-end fw-bold text-dark font-monospace">
                                            {{ number_format($cr->refund_amount, 2) }}
                                        </td>
                                        <td class="small text-secondary">
                                            {{ $cr->return_reason ?: '—' }}
                                        </td>
                                        <td class="pe-3 small text-muted">
                                            {{ $cr->creator?->name ?: 'System' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            <i class="bi bi-arrow-counterclockwise fs-1 d-block mb-2 text-secondary"></i>
                                            No customer return records found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($customerReturns->hasPages())
                        <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                            {{ $customerReturns->links() }}
                        </div>
                    @endif
                </div>

                {{-- Tab 2: Supplier Returns --}}
                <div class="tab-pane fade {{ $activeTab === 'supplier' ? 'show active' : '' }}" id="supplier-tab-pane" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small fw-semibold text-uppercase">
                                <tr>
                                    <th class="ps-3" style="width: 50px;">SI</th>
                                    <th>Date</th>
                                    <th>Return Invoice</th>
                                    <th>Supplier</th>
                                    <th>{{ __('messages.branch') }}</th>
                                    <th class="text-end">Total Amount</th>
                                    <th class="text-end">Refunded</th>
                                    <th class="text-end">Due Reduced</th>
                                    <th>Note</th>
                                    <th class="pe-3">Handled By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($supplierReturns as $index => $sr)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-muted">
                                            {{ $supplierReturns->firstItem() ? ($supplierReturns->firstItem() + $index) : ($index + 1) }}
                                        </td>
                                        <td class="text-secondary small font-monospace">
                                            {{ $sr->return_date ? $sr->return_date->format('Y-m-d') : '—' }}
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                                {{ $sr->return_invoice }}
                                            </span>
                                            @if($sr->purchase)
                                                <div class="small text-muted mt-1">PO: {{ $sr->purchase->invoice_no }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $sr->supplier?->name ?: '—' }}</div>
                                            <small class="text-secondary">{{ $sr->supplier?->company_name ?: '' }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                                {{ $sr->branch?->name ?: '—' }}
                                            </span>
                                        </td>
                                        <td class="text-end fw-bold text-dark font-monospace">
                                            {{ number_format($sr->total_amount, 2) }}
                                        </td>
                                        <td class="text-end text-success font-monospace">
                                            {{ number_format($sr->refunded_amount, 2) }}
                                        </td>
                                        <td class="text-end text-primary font-monospace">
                                            {{ number_format($sr->due_reduced, 2) }}
                                        </td>
                                        <td class="small text-secondary">
                                            {{ $sr->note ?: '—' }}
                                        </td>
                                        <td class="pe-3 small text-muted">
                                            {{ $sr->creator?->name ?: 'System' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-5 text-muted">
                                            <i class="bi bi-arrow-repeat fs-1 d-block mb-2 text-secondary"></i>
                                            No supplier return records found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($supplierReturns->hasPages())
                        <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                            {{ $supplierReturns->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Customer Return Modal --}}
<div class="modal fade" id="customerReturnModal" tabindex="-1" aria-labelledby="customerReturnModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('inventory.returns.customer.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-primary" id="customerReturnModalLabel"><i class="bi bi-arrow-counterclockwise me-2"></i> Record Customer Return</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" class="form-select" required>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ (auth()->user()->branch_id == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Returned Product <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Return Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Refund Amount</label>
                            <input type="number" step="0.01" min="0" name="refund_amount" class="form-control" placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Return Date <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Reason for Return <span class="text-danger">*</span></label>
                        <input type="text" name="return_reason" class="form-control" placeholder="e.g. Wrong item purchased, customer changed mind" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Save Return</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Supplier Return Modal --}}
<div class="modal fade" id="supplierReturnModal" tabindex="-1" aria-labelledby="supplierReturnModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('inventory.returns.supplier.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark" id="supplierReturnModalLabel"><i class="bi bi-arrow-repeat me-2 text-danger"></i> Record Supplier Return</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                            <select name="branch_id" class="form-select" required>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ (auth()->user()->branch_id == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" class="form-select" required>
                                <option value="">Select Supplier</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->company_name }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Total Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="total_amount" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Instant Cash Refund</label>
                            <input type="number" step="0.01" min="0" name="refunded_amount" class="form-control" placeholder="0.00">
                            <small class="text-muted">Balance will reduce supplier due balance.</small>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Note / Reason</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Reason for return to supplier..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Confirm Supplier Return</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
