@extends('admin.layouts.admin')

@section('title', 'Invoice ' . $sale->invoice_number)

@section('content')
<div class="container-fluid px-4 py-3">
    {{-- Header & Action Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Back to Sales
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-dark">Invoice: {{ $sale->invoice_number }}</h4>
                <small class="text-muted">Sold on {{ $sale->sold_at ? $sale->sold_at->format('d M, Y h:i A') : '—' }}</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('sales.print', ['sale' => $sale, 'paper' => '80mm']) }}" target="_blank" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-printer me-1"></i> Thermal Receipt (80mm)
            </a>
            <a href="{{ route('sales.print', ['sale' => $sale, 'paper' => '58mm']) }}" target="_blank" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-receipt me-1"></i> Receipt (58mm)
            </a>
            <a href="{{ route('sales.print', ['sale' => $sale, 'paper' => 'a4']) }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-file-earmark-text me-1"></i> A4 Invoice
            </a>
        </div>
    </div>

    {{-- Main Invoice Card --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
        <div class="card-body p-4 p-md-5">
            {{-- Store & Invoice Meta --}}
            <div class="row pb-4 mb-4 border-bottom">
                <div class="col-sm-6">
                    <h3 class="fw-bold text-primary mb-1">{{ $sale->company?->name ?: 'Micro POS' }}</h3>
                    <div class="text-muted small">{{ $sale->branch?->name ?: 'Main Branch' }}</div>
                    @if($sale->branch?->address)
                        <div class="text-muted small">{{ $sale->branch->address }}</div>
                    @endif
                    @if($sale->branch?->phone)
                        <div class="text-muted small"><i class="bi bi-telephone me-1"></i> {{ $sale->branch->phone }}</div>
                    @endif
                </div>
                <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                    <span class="badge {{ $sale->payment_status === 'paid' ? 'bg-success' : ($sale->payment_status === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }} px-3 py-2 fs-6 rounded-pill mb-2">
                        Payment: {{ ucfirst($sale->payment_status) }}
                    </span>
                    <div class="fw-bold font-monospace text-dark fs-5">{{ $sale->invoice_number }}</div>
                    <div class="text-muted small">Date: {{ $sale->sold_at ? $sale->sold_at->format('d M, Y h:i A') : '—' }}</div>
                    <div class="text-muted small">Cashier: {{ $sale->creator?->name ?: 'Staff' }}</div>
                </div>
            </div>

            {{-- Bill To Customer --}}
            <div class="row mb-4">
                <div class="col-sm-6">
                    <div class="text-muted small text-uppercase fw-semibold mb-1">Customer Details</div>
                    <div class="fs-5 fw-bold text-dark">{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Walk-in Customer') }}</div>
                    @if($sale->customer_phone || $sale->customer?->phone)
                        <div class="text-secondary small"><i class="bi bi-phone me-1"></i> {{ $sale->customer_phone ?: $sale->customer?->phone }}</div>
                    @endif
                    @if($sale->customer?->address)
                        <div class="text-secondary small"><i class="bi bi-geo-alt me-1"></i> {{ $sale->customer->address }}</div>
                    @endif
                </div>
            </div>

            {{-- Items Table --}}
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light text-secondary small fw-semibold text-uppercase">
                        <tr>
                            <th style="width: 50px;">SI</th>
                            <th>Item Description</th>
                            <th>SKU / Barcode</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->items as $index => $item)
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $item->product_name }}</div>
                                    @if($item->unit)
                                        <small class="text-muted">Unit: {{ $item->unit }}</small>
                                    @endif
                                </td>
                                <td class="font-monospace text-secondary small">
                                    {{ $item->sku }} {{ $item->barcode ? '| ' . $item->barcode : '' }}
                                </td>
                                <td class="text-end font-monospace text-secondary">
                                    {{ number_format($item->unit_price, 2) }}
                                </td>
                                <td class="text-center font-monospace fw-semibold">
                                    {{ number_format($item->quantity, 2) }}
                                </td>
                                <td class="text-end font-monospace text-muted">
                                    {{ $item->discount_total > 0 ? number_format($item->discount_total, 2) : '—' }}
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark">
                                    {{ number_format($item->line_total, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Calculation Summary --}}
            <div class="row justify-content-end mb-4">
                <div class="col-md-5 col-sm-7">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="text-secondary">Subtotal:</td>
                            <td class="text-end font-monospace">{{ number_format($sale->subtotal, 2) }}</td>
                        </tr>
                        @if($sale->line_discount_total > 0)
                            <tr>
                                <td class="text-secondary">Item Discounts:</td>
                                <td class="text-end font-monospace text-success">-{{ number_format($sale->line_discount_total, 2) }}</td>
                            </tr>
                        @endif
                        @if($sale->order_discount_total > 0)
                            <tr>
                                <td class="text-secondary">Order Discount ({{ $sale->order_discount_type }}):</td>
                                <td class="text-end font-monospace text-success">-{{ number_format($sale->order_discount_total, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="border-top border-bottom">
                            <td class="fw-bold fs-5 text-dark">Grand Total:</td>
                            <td class="text-end fw-bold fs-5 font-monospace text-primary">{{ number_format($sale->grand_total, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-secondary">Total Paid:</td>
                            <td class="text-end font-monospace text-success fw-semibold">{{ number_format($sale->paid_total, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-secondary">Due Amount:</td>
                            <td class="text-end font-monospace fw-bold {{ $sale->due_total > 0 ? 'text-danger' : 'text-muted' }}">
                                {{ number_format($sale->due_total, 2) }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Payment History --}}
            <div class="pt-3 border-top">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-credit-card me-2"></i> Payment History</h5>
                @if($sale->payments->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light small text-secondary">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Method</th>
                                    <th class="text-end">Amount</th>
                                    <th>Reference</th>
                                    <th>Received By</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->payments as $payment)
                                    <tr>
                                        <td class="small font-monospace">{{ $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i') : '—' }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border text-uppercase">{{ $payment->method }}</span>
                                        </td>
                                        <td class="text-end font-monospace fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
                                        <td class="small text-muted">{{ $payment->reference ?: '—' }}</td>
                                        <td class="small">{{ $payment->receiver?->name ?: 'Staff' }}</td>
                                        <td class="small text-secondary">{{ $payment->note ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted small">No payments recorded for this invoice yet.</p>
                @endif
            </div>

            @if($sale->note)
                <div class="mt-3 p-3 bg-light rounded text-secondary small">
                    <strong>Invoice Note:</strong> {{ $sale->note }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
