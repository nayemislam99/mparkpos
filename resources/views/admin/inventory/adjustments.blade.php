@extends('admin.layouts.admin')

@section('title', __('messages.stock_adjustment'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.stock_adjustment') }}</h4>
            <p class="text-muted small mb-0">Reconcile physical stock discrepancies by adding or deducting inventory units.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#adjustmentModal">
                <i class="bi bi-plus-circle me-1"></i> Add Adjustment
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-sliders fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Adjustments</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($adjustments->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-success-subtle text-success p-3 me-3">
                        <i class="bi bi-plus-circle-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Additions (+)</div>
                        <div class="fs-4 fw-bold text-success">+{{ number_format($totalAdditions, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-warning-subtle text-warning p-3 me-3">
                        <i class="bi bi-dash-circle-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Subtractions (-)</div>
                        <div class="fs-4 fw-bold text-warning">-{{ number_format($totalSubtractions, 2) }}</div>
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
            <form action="{{ route('inventory.adjustments') }}" method="GET" class="mb-4">
                <div class="row g-2 align-items-center">
                    @if(!$isBranchUser)
                        <div class="col-md-3 col-sm-6">
                            <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All Branches</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-3 col-sm-6">
                        <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All Adjustment Types</option>
                            <option value="addition" {{ $type === 'addition' ? 'selected' : '' }}>Addition (+)</option>
                            <option value="subtraction" {{ $type === 'subtraction' ? 'selected' : '' }}>Subtraction (-)</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-8">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Search by reason or product..." value="{{ $search }}">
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
                            <th>Date & Time</th>
                            <th>{{ __('messages.branch') }}</th>
                            <th>{{ __('messages.table_product') }}</th>
                            <th>{{ __('messages.lot_number') }}</th>
                            <th>Type</th>
                            <th class="text-end">Quantity</th>
                            <th>{{ __('messages.reason') }}</th>
                            <th>Handled By</th>
                            <th class="pe-3">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $index => $adj)
                            <tr>
                                <td class="ps-3 fw-semibold text-muted">
                                    {{ $adjustments->firstItem() ? ($adjustments->firstItem() + $index) : ($index + 1) }}
                                </td>
                                <td class="text-secondary small font-monospace">
                                    {{ $adj->created_at ? $adj->created_at->format('Y-m-d H:i') : '—' }}
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $adj->branch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-body">{{ $adj->product?->name ?: '—' }}</div>
                                    <small class="text-secondary font-monospace">SKU: {{ $adj->product?->sku ?: '—' }}</small>
                                </td>
                                <td>
                                    @if($adj->lot)
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            {{ $adj->lot->lot_number }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($adj->type === 'addition')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-plus-circle me-1"></i> Addition (+)
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                            <i class="bi bi-dash-circle me-1"></i> Subtraction (-)
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold font-monospace {{ $adj->type === 'addition' ? 'text-success' : 'text-danger' }}">
                                    {{ $adj->type === 'addition' ? '+' : '-' }}{{ number_format($adj->quantity, 2) }} {{ $adj->product?->unitType?->name ?: 'pcs' }}
                                </td>
                                <td class="fw-semibold text-dark">
                                    {{ $adj->reason }}
                                </td>
                                <td class="small text-muted">
                                    {{ $adj->creator?->name ?: 'System' }}
                                </td>
                                <td class="pe-3 small text-secondary">
                                    {{ $adj->note ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-sliders fs-1 d-block mb-2 text-secondary"></i>
                                    No stock adjustments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($adjustments->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $adjustments->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Stock Adjustment Modal --}}
<div class="modal fade" id="adjustmentModal" tabindex="-1" aria-labelledby="adjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('inventory.adjustments.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="adjustmentModalLabel"><i class="bi bi-sliders me-2 text-primary"></i> Record Stock Adjustment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" id="adj_branch_id" class="form-select" required>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ (auth()->user()->branch_id == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="adj_product_id" class="form-select" required onchange="loadAdjustmentLots()">
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Batch / Lot <span class="text-muted small">(Optional)</span></label>
                        <select name="product_lot_id" id="adj_lot_id" class="form-select">
                            <option value="">Specific Batch (Optional)</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Adjustment Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="addition">Addition (+)</option>
                                <option value="subtraction">Subtraction (-)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select" required>
                            <option value="Physical Count Mismatch">Physical Count Mismatch</option>
                            <option value="Stock Reconciliation">Stock Reconciliation</option>
                            <option value="Found Unrecorded Stock">Found Unrecorded Stock</option>
                            <option value="Damaged Write-off">Damaged Write-off</option>
                            <option value="Expired Stock Removal">Expired Stock Removal</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Note / Remarks</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Optional adjustment remarks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Save Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadAdjustmentLots() {
    const productId = document.getElementById('adj_product_id').value;
    const branchId = document.getElementById('adj_branch_id').value;
    const lotSelect = document.getElementById('adj_lot_id');
    lotSelect.innerHTML = '<option value="">Specific Batch (Optional)</option>';

    if (!productId) return;

    fetch(`{{ route('inventory.api.product-lots') }}?product_id=${productId}&branch_id=${branchId}`)
        .then(res => res.json())
        .then(data => {
            if (data.lots && data.lots.length > 0) {
                data.lots.forEach(lot => {
                    const opt = document.createElement('option');
                    opt.value = lot.id;
                    opt.textContent = `${lot.lot_number} (Qty: ${lot.current_quantity}${lot.expiry_date ? ', Exp: ' + lot.expiry_date : ''})`;
                    lotSelect.appendChild(opt);
                });
            }
        })
        .catch(err => console.error('Error loading lots:', err));
}
</script>
@endsection
