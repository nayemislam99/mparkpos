@extends('admin.layouts.dashboard')

@section('title', 'Purchase List | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Purchase List</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Purchase List</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchases.export-pdf', request()->query()) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3 fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> Combined PDF
            </a>
            <a href="{{ route('purchases.create') }}" class="btn btn-primary btn-sm px-3 fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> Add Stock In / Purchase
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Total Invoiced</div>
                        <div class="fs-4 fw-bold text-dark mt-1">৳ {{ number_format($stats['total_purchases'] ?? 0, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-primary-subtle text-primary">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">General Purchases</div>
                        <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['general_count'] ?? 0 }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-info-subtle text-info">
                        <i class="bi bi-truck fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Own Stock Entries</div>
                        <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['ownstock_count'] ?? 0 }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-warning-subtle text-warning">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Opening Stock</div>
                        <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['opening_count'] ?? 0 }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-success-subtle text-success">
                        <i class="bi bi-flag fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3">
            <form action="{{ route('purchases.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-12 col-md-3">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search invoice, ref, supplier..." value="{{ request('q') }}">
                </div>
                <div class="col-6 col-md-2">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="general" {{ request('type') === 'general' ? 'selected' : '' }}>General Purchase</option>
                        <option value="ownstock" {{ request('type') === 'ownstock' ? 'selected' : '' }}>Own Stock</option>
                        <option value="opening" {{ request('type') === 'opening' ? 'selected' : '' }}>Opening Stock</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-1">
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}" title="Start Date">
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}" title="End Date">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3 flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Purchases Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">#</th>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Supplier</th>
                            <th>Branch</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Due</th>
                            <th class="text-center">Payment</th>
                            <th class="text-center pe-3" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $index => $purchase)
                            <tr>
                                <td class="ps-3 text-muted small">{{ $purchases->firstItem() + $index }}</td>
                                <td>
                                    <a href="{{ route('purchases.show', $purchase) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                        {{ $purchase->invoice_no }}
                                    </a>
                                    @if($purchase->reference_no)
                                        <div class="text-muted small" style="font-size:11px;">Ref: {{ $purchase->reference_no }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $purchase->purchase_date->format('d M, Y') }}</td>
                                <td>
                                    @if($purchase->purchase_type === 'general')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">General</span>
                                    @elseif($purchase->purchase_type === 'ownstock')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Own Stock</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Opening</span>
                                    @endif
                                </td>
                                <td>
                                    @if($purchase->supplier)
                                        <div class="fw-semibold small text-dark">{{ $purchase->supplier->name }}</div>
                                        <div class="text-muted" style="font-size:11px;">{{ $purchase->supplier->phone }}</div>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $purchase->branch->name ?? 'Default' }}</span>
                                </td>
                                <td class="text-center font-monospace small">
                                    {{ $purchase->items->count() }}
                                </td>
                                <td class="text-end fw-bold text-dark font-monospace">
                                    {{ number_format($purchase->total_amount, 2) }}
                                </td>
                                <td class="text-end text-success font-monospace small">
                                    {{ number_format($purchase->paid_amount, 2) }}
                                </td>
                                <td class="text-end text-danger font-monospace small">
                                    {{ number_format($purchase->due_amount, 2) }}
                                </td>
                                <td class="text-center">
                                    @if($purchase->payment_status === 'paid')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Paid</span>
                                    @elseif($purchase->payment_status === 'partial')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Partial</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Due</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3">
                                    <div class="btn-group btn-group-sm">
                                        @can('purchases.view')
                                            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-outline-secondary btn-sm" title="View Voucher">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        @endcan
                                        @can('purchases.delete')
                                            <form action="{{ route('purchases.destroy', $purchase) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this purchase and revert stock?');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                    No purchases found matching your filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($purchases->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $purchases->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
