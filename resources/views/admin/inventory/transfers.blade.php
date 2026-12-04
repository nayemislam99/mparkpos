@extends('admin.layouts.admin')

@section('title', __('messages.stock_transfer'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.stock_transfer') }}</h4>
            <p class="text-muted small mb-0">Transfer inventory products and batches between company shop branches.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#transferModal">
                <i class="bi bi-arrow-left-right me-1"></i> New Transfer
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-arrow-left-right fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Transfers</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($transfers->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-info-subtle text-info p-3 me-3">
                        <i class="bi bi-box-arrow-right fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Transferred Qty</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalTransferredQty, 2) }}</div>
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
            <form action="{{ route('inventory.transfers') }}" method="GET" class="mb-4">
                <div class="row g-2 align-items-center">
                    <div class="col-md-3 col-sm-6">
                        <select name="from_branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">From: All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ $fromBranchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <select name="to_branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">To: All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ $toBranchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-8">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Search reference, product, note..." value="{{ $search }}">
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
                            <th>Date</th>
                            <th>Reference No</th>
                            <th>From Branch</th>
                            <th>To Branch</th>
                            <th>{{ __('messages.table_product') }}</th>
                            <th>{{ __('messages.lot_number') }}</th>
                            <th class="text-end">Quantity</th>
                            <th>Status</th>
                            <th>Handled By</th>
                            <th class="pe-3">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $index => $tr)
                            <tr>
                                <td class="ps-3 fw-semibold text-muted">
                                    {{ $transfers->firstItem() ? ($transfers->firstItem() + $index) : ($index + 1) }}
                                </td>
                                <td class="text-secondary small font-monospace">
                                    {{ $tr->transfer_date ? $tr->transfer_date->format('Y-m-d') : '—' }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                        {{ $tr->reference_no }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $tr->fromBranch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary px-2 py-1">
                                        {{ $tr->toBranch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-body">{{ $tr->product?->name ?: '—' }}</div>
                                    <small class="text-secondary font-monospace">SKU: {{ $tr->product?->sku ?: '—' }}</small>
                                </td>
                                <td>
                                    @if($tr->lot)
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            {{ $tr->lot->lot_number }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-dark font-monospace">
                                    {{ number_format($tr->quantity, 2) }} {{ $tr->product?->unitType?->name ?: 'pcs' }}
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="bi bi-check-all me-1"></i> Completed
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    {{ $tr->creator?->name ?: 'System' }}
                                </td>
                                <td class="pe-3 small text-secondary">
                                    {{ $tr->note ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-arrow-left-right fs-1 d-block mb-2 text-secondary"></i>
                                    No stock transfer records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transfers->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $transfers->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Stock Transfer Modal --}}
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('inventory.transfers.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="transferModalLabel"><i class="bi bi-arrow-left-right me-2 text-primary"></i> Transfer Stock Between Branches</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">From Branch <span class="text-danger">*</span></label>
                            <select name="from_branch_id" id="tr_from_branch_id" class="form-select" required onchange="loadTransferLots()">
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ (auth()->user()->branch_id == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">To Branch <span class="text-danger">*</span></label>
                            <select name="to_branch_id" class="form-select" required>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="tr_product_id" class="form-select" required onchange="loadTransferLots()">
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Batch / Lot <span class="text-muted small">(Optional)</span></label>
                        <select name="product_lot_id" id="tr_lot_id" class="form-select">
                            <option value="">Specific Batch (Optional)</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Transfer Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Transfer Date <span class="text-danger">*</span></label>
                            <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Note / Reason</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Transfer reference or reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Confirm Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadTransferLots() {
    const productId = document.getElementById('tr_product_id').value;
    const branchId = document.getElementById('tr_from_branch_id').value;
    const lotSelect = document.getElementById('tr_lot_id');
    lotSelect.innerHTML = '<option value="">Specific Batch (Optional)</option>';

    if (!productId || !branchId) return;

    fetch(`{{ route('inventory.api.product-lots') }}?product_id=${productId}&branch_id=${branchId}`)
        .then(res => res.json())
        .then(data => {
            if (data.lots && data.lots.length > 0) {
                data.lots.forEach(lot => {
                    const opt = document.createElement('option');
                    opt.value = lot.id;
                    opt.textContent = `${lot.lot_number} (Avail: ${lot.current_quantity}${lot.expiry_date ? ', Exp: ' + lot.expiry_date : ''})`;
                    lotSelect.appendChild(opt);
                });
            }
        })
        .catch(err => console.error('Error loading lots:', err));
}
</script>
@endsection
