@extends('admin.layouts.admin')

@section('title', __('messages.product_ledger'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.product_ledger') }}</h4>
            <p class="text-muted small mb-0">Track all incoming, outgoing, and adjustment stock movements chronologically.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.stock-list') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-boxes me-1"></i> {{ __('messages.stock_list') }}
            </a>
            <a href="{{ route('inventory.adjustments') }}" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-sliders me-1"></i> {{ __('messages.stock_adjustment') }}
            </a>
        </div>
    </div>

    {{-- Stats Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-success-subtle text-success p-3 me-3">
                        <i class="bi bi-arrow-down-left fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Inflow (+)</div>
                        <div class="fs-4 fw-bold text-success">+{{ number_format($totalInflow, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-danger-subtle text-danger p-3 me-3">
                        <i class="bi bi-arrow-up-right fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Outflow (-)</div>
                        <div class="fs-4 fw-bold text-danger">-{{ number_format($totalOutflow, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-calculator fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Net Movement</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalInflow - $totalOutflow, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-info-subtle text-info p-3 me-3">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">{{ $productId ? 'Selected Product Stock' : 'Total Filtered Movements' }}</div>
                        <div class="fs-4 fw-bold text-dark">{{ $productId ? number_format($currentStockTotal, 2) : number_format($movements->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Filter & Data Table --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-body p-4">
            {{-- Filter Bar --}}
            <form action="{{ route('inventory.product-ledger') }}" method="GET" class="mb-4">
                <div class="row g-2 align-items-center">
                    <div class="col-md-3 col-sm-6">
                        <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Products</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>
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
                    <div class="col-md-2 col-sm-4">
                        <select name="movement_type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $movementType === 'all' ? 'selected' : '' }}>All Types</option>
                            <option value="purchase" {{ $movementType === 'purchase' ? 'selected' : '' }}>Purchase / Stock In</option>
                            <option value="sale" {{ $movementType === 'sale' ? 'selected' : '' }}>POS Sale</option>
                            <option value="adjustment_add" {{ $movementType === 'adjustment_add' ? 'selected' : '' }}>Adjustment (+)</option>
                            <option value="adjustment_sub" {{ $movementType === 'adjustment_sub' ? 'selected' : '' }}>Adjustment (-)</option>
                            <option value="transfer_in" {{ $movementType === 'transfer_in' ? 'selected' : '' }}>Transfer In</option>
                            <option value="transfer_out" {{ $movementType === 'transfer_out' ? 'selected' : '' }}>Transfer Out</option>
                            <option value="damage" {{ $movementType === 'damage' ? 'selected' : '' }}>Damage / Loss</option>
                            <option value="return_customer" {{ $movementType === 'return_customer' ? 'selected' : '' }}>Customer Return</option>
                            <option value="return_supplier" {{ $movementType === 'return_supplier' ? 'selected' : '' }}>Supplier Return</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}" placeholder="Start Date">
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}" placeholder="End Date">
                    </div>
                    <div class="col-md-1 col-sm-12 text-end">
                        <button class="btn btn-outline-primary btn-sm w-100" type="submit" title="Filter"><i class="bi bi-filter"></i> Filter</button>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small fw-semibold text-uppercase">
                        <tr>
                            <th class="ps-3">Date & Time</th>
                            <th>{{ __('messages.table_product') }}</th>
                            <th>{{ __('messages.branch') }}</th>
                            <th>{{ __('messages.movement_type') }}</th>
                            <th class="text-end text-success">{{ __('messages.in_qty') }}</th>
                            <th class="text-end text-danger">{{ __('messages.out_qty') }}</th>
                            <th class="text-end">{{ __('messages.running_balance') }}</th>
                            <th>Handled By</th>
                            <th class="pe-3">Reference / Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $index => $mov)
                            @php
                                $isPositive = (float) $mov->quantity_delta > 0;
                                $deltaVal = abs((float) $mov->quantity_delta);
                            @endphp
                            <tr>
                                <td class="ps-3 text-secondary small font-monospace">
                                    {{ $mov->created_at ? $mov->created_at->format('Y-m-d H:i') : '—' }}
                                </td>
                                <td>
                                    <div class="fw-bold text-body">{{ $mov->product?->name ?: '—' }}</div>
                                    <small class="text-secondary font-monospace">SKU: {{ $mov->product?->sku ?: '—' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $mov->branch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    @switch($mov->movement_type)
                                        @case('purchase')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-box-arrow-in-down me-1"></i> Purchase In
                                            </span>
                                            @break
                                        @case('sale')
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                                <i class="bi bi-cart-check me-1"></i> POS Sale
                                            </span>
                                            @break
                                        @case('adjustment_add')
                                            <span class="badge bg-teal-subtle text-info border border-info-subtle px-2 py-1">
                                                <i class="bi bi-plus-circle me-1"></i> Adjust (+)
                                            </span>
                                            @break
                                        @case('adjustment_sub')
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                                <i class="bi bi-dash-circle me-1"></i> Adjust (-)
                                            </span>
                                            @break
                                        @case('transfer_in')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                                <i class="bi bi-arrow-down-left-square me-1"></i> Transfer In
                                            </span>
                                            @break
                                        @case('transfer_out')
                                            <span class="badge bg-dark-subtle text-secondary border px-2 py-1">
                                                <i class="bi bi-arrow-up-right-square me-1"></i> Transfer Out
                                            </span>
                                            @break
                                        @case('damage')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="bi bi-exclamation-triangle me-1"></i> Damage
                                            </span>
                                            @break
                                        @case('return_customer')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Customer Return
                                            </span>
                                            @break
                                        @case('return_supplier')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="bi bi-arrow-repeat me-1"></i> Supplier Return
                                            </span>
                                            @break
                                        @default
                                            <span class="badge bg-light text-dark border px-2 py-1">
                                                {{ ucfirst($mov->movement_type) }}
                                            </span>
                                    @endswitch
                                </td>
                                <td class="text-end text-success fw-semibold">
                                    {{ $isPositive ? '+' . number_format($deltaVal, 2) : '—' }}
                                </td>
                                <td class="text-end text-danger fw-semibold">
                                    {{ !$isPositive ? '-' . number_format($deltaVal, 2) : '—' }}
                                </td>
                                <td class="text-end fw-bold text-dark font-monospace">
                                    {{ number_format((float) $mov->balance_after, 2) }}
                                </td>
                                <td class="small text-muted">
                                    {{ $mov->creator?->name ?: 'System' }}
                                </td>
                                <td class="pe-3 small text-secondary">
                                    {{ $mov->note ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2 text-secondary"></i>
                                    No stock movement records found for the selected criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($movements->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $movements->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
