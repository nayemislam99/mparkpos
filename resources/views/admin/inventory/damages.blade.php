@extends('admin.layouts.admin')

@section('title', __('messages.damage_loss'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.damage_loss') }}</h4>
            <p class="text-muted small mb-0">Record and track inventory wastage, broken goods, expired items, and shrinkage losses.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-danger btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#damageModal">
                <i class="bi bi-exclamation-triangle me-1"></i> Record Damage / Loss
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-danger-subtle text-danger p-3 me-3">
                        <i class="bi bi-exclamation-octagon fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Damage Incidents</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($damages->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-warning-subtle text-warning p-3 me-3">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Damaged Units</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalDamagedQty, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-dark-subtle text-danger p-3 me-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Loss Value</div>
                        <div class="fs-4 fw-bold text-danger">{{ number_format($totalLossValue, 2) }}</div>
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
            <form action="{{ route('inventory.damages') }}" method="GET" class="mb-4">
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
                        <select name="reason" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $reason === 'all' ? 'selected' : '' }}>All Loss Reasons</option>
                            <option value="Damaged / Broken" {{ $reason === 'Damaged / Broken' ? 'selected' : '' }}>Damaged / Broken</option>
                            <option value="Expired" {{ $reason === 'Expired' ? 'selected' : '' }}>Expired</option>
                            <option value="Spoiled / Leaked" {{ $reason === 'Spoiled / Leaked' ? 'selected' : '' }}>Spoiled / Leaked</option>
                            <option value="Lost / Stolen" {{ $reason === 'Lost / Stolen' ? 'selected' : '' }}>Lost / Stolen</option>
                            <option value="Other" {{ $reason === 'Other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-8">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Search product, note, reason..." value="{{ $search }}">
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
                            <th>{{ __('messages.branch') }}</th>
                            <th>{{ __('messages.table_product') }}</th>
                            <th>{{ __('messages.lot_number') }}</th>
                            <th class="text-end">Damaged Qty</th>
                            <th class="text-end">{{ __('messages.loss_value') }}</th>
                            <th>{{ __('messages.reason') }}</th>
                            <th>Handled By</th>
                            <th class="pe-3">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($damages as $index => $dmg)
                            <tr>
                                <td class="ps-3 fw-semibold text-muted">
                                    {{ $damages->firstItem() ? ($damages->firstItem() + $index) : ($index + 1) }}
                                </td>
                                <td class="text-secondary small font-monospace">
                                    {{ $dmg->damage_date ? $dmg->damage_date->format('Y-m-d') : '—' }}
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $dmg->branch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-body">{{ $dmg->product?->name ?: '—' }}</div>
                                    <small class="text-secondary font-monospace">SKU: {{ $dmg->product?->sku ?: '—' }}</small>
                                </td>
                                <td>
                                    @if($dmg->lot)
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            {{ $dmg->lot->lot_number }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-danger font-monospace">
                                    -{{ number_format($dmg->quantity, 2) }} {{ $dmg->product?->unitType?->name ?: 'pcs' }}
                                </td>
                                <td class="text-end fw-bold text-danger font-monospace">
                                    {{ number_format($dmg->loss_value, 2) }}
                                </td>
                                <td>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                        {{ $dmg->reason }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    {{ $dmg->creator?->name ?: 'System' }}
                                </td>
                                <td class="pe-3 small text-secondary">
                                    {{ $dmg->note ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-exclamation-triangle fs-1 d-block mb-2 text-secondary"></i>
                                    No damage or loss records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($damages->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $damages->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Record Damage Modal --}}
<div class="modal fade" id="damageModal" tabindex="-1" aria-labelledby="damageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('inventory.damages.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-danger" id="damageModalLabel"><i class="bi bi-exclamation-triangle me-2"></i> Record Damage / Loss</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" id="dmg_branch_id" class="form-select" required onchange="loadDamageLots()">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ (auth()->user()->branch_id == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="dmg_product_id" class="form-select" required onchange="loadDamageLots(); calculateLossValue();">
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-cost="{{ $p->cost_price }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Batch / Lot <span class="text-muted small">(Optional)</span></label>
                        <select name="product_lot_id" id="dmg_lot_id" class="form-select">
                            <option value="">Specific Batch (Optional)</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Damaged Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" id="dmg_quantity" class="form-control" placeholder="0.00" required oninput="calculateLossValue()">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Loss Value</label>
                            <input type="number" step="0.01" min="0" name="loss_value" id="dmg_loss_value" class="form-control" placeholder="0.00">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                            <select name="reason" class="form-select" required>
                                <option value="Damaged / Broken">Damaged / Broken</option>
                                <option value="Expired">Expired</option>
                                <option value="Spoiled / Leaked">Spoiled / Leaked</option>
                                <option value="Lost / Stolen">Lost / Stolen</option>
                                <option value="Quality Defect">Quality Defect</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Damage Date <span class="text-danger">*</span></label>
                            <input type="date" name="damage_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Note / Remarks</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Details of how the damage occurred..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold px-4"><i class="bi bi-check-circle me-1"></i> Save Damage Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadDamageLots() {
    const productId = document.getElementById('dmg_product_id').value;
    const branchId = document.getElementById('dmg_branch_id').value;
    const lotSelect = document.getElementById('dmg_lot_id');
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

function calculateLossValue() {
    const prodSelect = document.getElementById('dmg_product_id');
    const selectedOption = prodSelect.options[prodSelect.selectedIndex];
    const cost = selectedOption ? parseFloat(selectedOption.getAttribute('data-cost') || 0) : 0;
    const qty = parseFloat(document.getElementById('dmg_quantity').value || 0);
    const lossInput = document.getElementById('dmg_loss_value');

    if (qty > 0 && cost > 0) {
        lossInput.value = (qty * cost).toFixed(2);
    }
}
</script>
@endsection
