@extends('admin.layouts.admin')

@section('title', __('messages.stock_list'))

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">{{ __('messages.stock_list') }} ({{ __('messages.batch_wise_stock') }})</h4>
            <p class="text-muted small mb-0">{{ __('messages.lot_number') }}-wise inventory tracking, expiry monitoring, and valuation.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.product-ledger') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-clock-history me-1"></i> {{ __('messages.product_ledger') }}
            </a>
            <a href="{{ route('inventory.adjustments') }}" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-sliders me-1"></i> {{ __('messages.stock_adjustment') }}
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="bi bi-layers-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Batches</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalBatches) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-success-subtle text-success p-3 me-3">
                        <i class="bi bi-box-seam-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">In-Stock Quantity</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalInStockQty, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 bg-info-subtle text-info p-3 me-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Total Valuation</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($totalValuation, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-3 {{ $expiringBatchesCount > 0 ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' }} p-3 me-3">
                        <i class="bi bi-alarm fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Expiring Soon (30d)</div>
                        <div class="fs-4 fw-bold {{ $expiringBatchesCount > 0 ? 'text-danger' : 'text-dark' }}">{{ number_format($expiringBatchesCount) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Filter & Data Table --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-body p-4">
            {{-- Filter Bar --}}
            <form action="{{ route('inventory.stock-list') }}" method="GET" class="mb-4">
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
                        <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Products</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <select name="expiry_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $expiryFilter === 'all' ? 'selected' : '' }}>Expiry: All</option>
                            <option value="expiring_soon" {{ $expiryFilter === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon (&le;30d)</option>
                            <option value="expired" {{ $expiryFilter === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="fresh" {{ $expiryFilter === 'fresh' ? 'selected' : '' }}>Fresh / No Expiry</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <select name="stock_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $stockFilter === 'all' ? 'selected' : '' }}>Stock: All</option>
                            <option value="in_stock" {{ $stockFilter === 'in_stock' ? 'selected' : '' }}>In Stock (&gt;0)</option>
                            <option value="exhausted" {{ $stockFilter === 'exhausted' ? 'selected' : '' }}>Exhausted (0)</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control" placeholder="Search batch/product..." value="{{ $search }}">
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
                            <th>{{ __('messages.lot_number') }}</th>
                            <th>{{ __('messages.table_product') }}</th>
                            <th>{{ __('messages.branch') }}</th>
                            <th class="text-end">{{ __('messages.table_cost_price') }}</th>
                            <th class="text-end">{{ __('messages.table_sale_price') }}</th>
                            <th class="text-center">{{ __('messages.current_qty') }}</th>
                            <th class="text-center">{{ __('messages.initial_qty') }}</th>
                            <th>{{ __('messages.expiry_date') }}</th>
                            <th>{{ __('messages.received_date') }}</th>
                            <th class="text-end pe-3" style="width: 100px;">{{ __('messages.table_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lots as $index => $lot)
                            @php
                                $isExpired = $lot->expiry_date && $lot->expiry_date->isPast();
                                $isExpiringSoon = $lot->expiry_date && !$isExpired && $lot->expiry_date->diffInDays(now()) <= 30;
                            @endphp
                            <tr>
                                <td class="ps-3 fw-semibold text-muted">
                                    {{ $lots->firstItem() ? ($lots->firstItem() + $index) : ($index + 1) }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                        {{ $lot->lot_number }}
                                    </span>
                                    @if($lot->purchase)
                                        <div class="small text-muted mt-1">PO: {{ $lot->purchase->invoice_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-body">{{ $lot->product?->name ?: '—' }}</div>
                                    <small class="text-secondary font-monospace">SKU: {{ $lot->product?->sku ?: '—' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        {{ $lot->branch?->name ?: '—' }}
                                    </span>
                                </td>
                                <td class="text-end text-secondary">
                                    {{ number_format($lot->cost_price, 2) }}
                                </td>
                                <td class="text-end fw-bold text-primary">
                                    {{ number_format($lot->sale_price, 2) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $lot->current_quantity > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} px-2 py-1 rounded-pill fw-semibold">
                                        {{ number_format($lot->current_quantity, 2) }} {{ $lot->product?->unitType?->name ?: 'pcs' }}
                                    </span>
                                </td>
                                <td class="text-center text-muted">
                                    {{ number_format($lot->initial_quantity, 2) }}
                                </td>
                                <td>
                                    @if($lot->expiry_date)
                                        <span class="badge {{ $isExpired ? 'bg-danger text-white' : ($isExpiringSoon ? 'bg-warning text-dark' : 'bg-light text-secondary border') }} px-2 py-1">
                                            {{ $lot->expiry_date->format('Y-m-d') }}
                                        </span>
                                        @if($isExpired)
                                            <div class="small text-danger mt-1">Expired</div>
                                        @elseif($isExpiringSoon)
                                            <div class="small text-warning mt-1">{{ (int) $lot->expiry_date->diffInDays(now()) }}d remaining</div>
                                        @endif
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-secondary small">
                                    {{ $lot->received_date ? $lot->received_date->format('Y-m-d') : ($lot->created_at ? $lot->created_at->format('Y-m-d') : '—') }}
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('inventory.product-ledger', ['product_id' => $lot->product_id, 'branch_id' => $lot->branch_id]) }}" class="btn btn-sm btn-outline-info px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.product_ledger') }}">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                        <a href="{{ route('inventory.adjustments', ['branch_id' => $lot->branch_id]) }}" class="btn btn-sm btn-outline-warning px-2 py-1" style="border-radius: 6px;" title="{{ __('messages.stock_adjustment') }}">
                                            <i class="bi bi-sliders"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-boxes fs-1 d-block mb-2 text-secondary"></i>
                                    No batch or lot records found in inventory.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($lots->hasPages())
                <div class="card-footer bg-white py-3 border-top d-flex justify-content-end">
                    {{ $lots->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
