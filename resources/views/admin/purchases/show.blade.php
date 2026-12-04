@extends('admin.layouts.dashboard')

@section('title', 'Purchase Invoice #' . $purchase->invoice_no . ' | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
    @media print {
        body { background: #fff !important; }
        .sidebar, .header, .btn, nav { display: none !important; }
        .pos-invoice-card { border: none !important; box-shadow: none !important; margin: 0 !important; width: 100% !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    {{-- Action Bar --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Purchase Invoice</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
                    <li class="breadcrumb-item active" aria-current="page">#{{ $purchase->invoice_no }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Voucher
            </button>
            <a href="{{ route('purchases.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> New Stock In
            </a>
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Purchase List
            </a>
        </div>
    </div>

    {{-- Invoice Voucher Card --}}
    <div class="card border-0 shadow-sm rounded-3 pos-invoice-card max-w-4xl mx-auto mb-4">
        <div class="card-body p-4 p-md-5">
            {{-- Header with Company & Voucher info --}}
            <div class="row align-items-start justify-content-between border-bottom pb-4 mb-4">
                <div class="col-12 col-md-6 mb-3 mb-md-0">
                    <h3 class="fw-bold text-primary mb-1">{{ $purchase->company->name ?? 'Micro POS' }}</h3>
                    <p class="text-muted small mb-1">{{ $purchase->branch->name ?? 'Head Office' }} - {{ $purchase->branch->address ?? '' }}</p>
                    <p class="text-muted small mb-0 font-monospace">Phone: {{ $purchase->branch->phone ?? '—' }} | BIN: {{ $purchase->branch->branch_bin ?? '—' }}</p>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <h4 class="fw-bold text-dark font-monospace mb-1">#{{ $purchase->invoice_no }}</h4>
                    <div class="mb-1">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                            {{ $purchase->type_label }}
                        </span>
                    </div>
                    <p class="text-muted small mb-0">Date: <strong>{{ $purchase->purchase_date->format('d M, Y') }}</strong></p>
                    <p class="text-muted small mb-0">Receiver: {{ $purchase->creator->name ?? 'Admin' }}</p>
                </div>
            </div>

            {{-- Supplier / Stock Details --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <div class="p-3 rounded bg-light border">
                        <h6 class="fw-bold text-dark text-uppercase small mb-2">Supplier Details</h6>
                        @if($purchase->supplier)
                            <div class="fw-bold text-dark">{{ $purchase->supplier->name }}</div>
                            @if($purchase->supplier->company_name)
                                <div class="text-muted small">{{ $purchase->supplier->company_name }}</div>
                            @endif
                            <div class="text-muted small font-monospace">{{ $purchase->supplier->phone }}</div>
                            <div class="text-muted small">{{ $purchase->supplier->address ?? '—' }}</div>
                        @else
                            <div class="text-secondary fst-italic">Own In-House Stock Entry (No external supplier)</div>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-3 rounded bg-light border">
                        <h6 class="fw-bold text-dark text-uppercase small mb-2">Destination Godown / Branch</h6>
                        <div class="fw-bold text-dark">{{ $purchase->branch->name ?? 'Main Branch' }}</div>
                        <div class="text-muted small">Items added to branch inventory stock</div>
                        @if($purchase->note)
                            <div class="mt-2 pt-2 border-top text-muted small"><strong>Note:</strong> {{ $purchase->note }}</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Items Table --}}
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Product Information</th>
                            <th class="text-end" style="width: 120px;">Quantity</th>
                            <th class="text-end" style="width: 140px;">Unit Cost</th>
                            <th class="text-end" style="width: 150px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->items as $idx => $item)
                            <tr>
                                <td class="text-center text-muted small">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark small">{{ $item->product->name ?? 'Product' }}</div>
                                    <div class="text-muted font-monospace" style="font-size:11px;">
                                        <span>Barcode: {{ $item->product->barcode ?? '—' }}</span>
                                        @if($item->variation)
                                            <span class="badge bg-info-subtle text-info ms-1">{{ $item->variation->name }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end font-monospace">
                                    {{ number_format($item->quantity, 3) }} {{ $item->product->unit ?? 'pcs' }}
                                </td>
                                <td class="text-end font-monospace">
                                    ৳ {{ number_format($item->purchase_price, 2) }}
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark">
                                    ৳ {{ number_format($item->subtotal, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Subtotal:</th>
                            <th class="text-end font-monospace">৳ {{ number_format($purchase->subtotal, 2) }}</th>
                        </tr>
                        @if($purchase->discount_amount > 0)
                            <tr>
                                <th colspan="4" class="text-end text-muted">Discount:</th>
                                <th class="text-end font-monospace text-danger">- ৳ {{ number_format($purchase->discount_amount, 2) }}</th>
                            </tr>
                        @endif
                        @if($purchase->tax_amount > 0)
                            <tr>
                                <th colspan="4" class="text-end text-muted">Tax / VAT:</th>
                                <th class="text-end font-monospace">+ ৳ {{ number_format($purchase->tax_amount, 2) }}</th>
                            </tr>
                        @endif
                        @if($purchase->shipping_cost > 0)
                            <tr>
                                <th colspan="4" class="text-end text-muted">Shipping / Labour:</th>
                                <th class="text-end font-monospace">+ ৳ {{ number_format($purchase->shipping_cost, 2) }}</th>
                            </tr>
                        @endif
                        <tr class="table-light fs-6">
                            <th colspan="4" class="text-end fw-bold">Grand Total:</th>
                            <th class="text-end font-monospace fw-bold text-primary">৳ {{ number_format($purchase->total_amount, 2) }}</th>
                        </tr>
                        @if($purchase->isGeneral())
                            <tr>
                                <th colspan="4" class="text-end text-success">Paid Amount ({{ ucfirst($purchase->payment_method ?? 'Cash') }}):</th>
                                <th class="text-end font-monospace text-success fw-bold">৳ {{ number_format($purchase->paid_amount, 2) }}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end text-danger">Due Amount:</th>
                                <th class="text-end font-monospace text-danger fw-bold">৳ {{ number_format($purchase->due_amount, 2) }}</th>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>

            {{-- Signature Strip --}}
            <div class="row pt-5 mt-5 text-center text-muted small">
                <div class="col-4">
                    <div class="border-top pt-2">Prepared By</div>
                </div>
                <div class="col-4">
                    <div class="border-top pt-2">Warehouse / Store In-Charge</div>
                </div>
                <div class="col-4">
                    <div class="border-top pt-2">Authorized Signature</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
