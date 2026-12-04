<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace;
        }
        body {
            background-color: #f5f5f5;
            padding: 20px 0;
            color: #000;
        }
        .no-print {
            text-align: center;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 16px;
            margin: 0 4px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #ccc;
            background: #fff;
            color: #333;
        }
        .btn-primary {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }
        .btn.active {
            background: #212529;
            color: #fff;
            border-color: #212529;
        }

        /* Paper Containers */
        .receipt-container {
            background: #fff;
            margin: 0 auto;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .paper-58mm {
            width: 58mm;
            max-width: 58mm;
            font-size: 11px;
            padding: 8px;
        }
        .paper-80mm {
            width: 80mm;
            max-width: 80mm;
            font-size: 12px;
            padding: 12px;
        }
        .paper-a4 {
            width: 210mm;
            max-width: 210mm;
            min-height: 297mm;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
            padding: 30px;
        }

        /* Thermal Styles */
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .divider {
            border-bottom: 1px dashed #000;
            margin: 8px 0;
        }
        .divider-double {
            border-bottom: 2px solid #000;
            margin: 8px 0;
        }
        .store-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-size: 0.9em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }
        th, td {
            padding: 3px 0;
        }
        th {
            border-bottom: 1px solid #000;
            font-weight: bold;
        }
        .barcode-box {
            letter-spacing: 4px;
            font-weight: bold;
            margin: 8px 0;
            text-align: center;
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt-container {
                box-shadow: none;
                margin: 0;
                padding: 5px;
            }
            @page {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    {{-- Top Controls --}}
    <div class="no-print">
        <a href="?paper=58mm&auto=0" class="btn {{ $paper === '58mm' ? 'active' : '' }}">58mm Thermal</a>
        <a href="?paper=80mm&auto=0" class="btn {{ $paper === '80mm' ? 'active' : '' }}">80mm Thermal</a>
        <a href="?paper=a4&auto=0" class="btn {{ $paper === 'a4' ? 'active' : '' }}">A4 Invoice</a>
        <button onclick="window.print()" class="btn btn-primary">Print Now</button>
        <button onclick="window.close()" class="btn">Close</button>
    </div>

    {{-- Printable Paper Container --}}
    <div class="receipt-container paper-{{ $paper }}">
        {{-- Header --}}
        <div class="text-center">
            <div class="store-title">{{ $sale->company?->name ?: 'Micro POS' }}</div>
            <div>{{ $sale->branch?->name ?: 'Main Store' }}</div>
            @if($sale->branch?->address)
                <div style="font-size: 0.85em;">{{ $sale->branch->address }}</div>
            @endif
            @if($sale->branch?->phone)
                <div style="font-size: 0.85em;">Tel: {{ $sale->branch->phone }}</div>
            @endif
        </div>

        <div class="divider-double"></div>

        {{-- Meta --}}
        <div class="meta-row">
            <span>Invoice:</span>
            <span class="fw-bold">{{ $sale->invoice_number }}</span>
        </div>
        <div class="meta-row">
            <span>Date:</span>
            <span>{{ $sale->sold_at ? $sale->sold_at->format('Y-m-d H:i') : date('Y-m-d H:i') }}</span>
        </div>
        <div class="meta-row">
            <span>Cashier:</span>
            <span>{{ $sale->creator?->name ?: 'Staff' }}</span>
        </div>
        <div class="meta-row">
            <span>Customer:</span>
            <span>{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Walk-in') }}</span>
        </div>

        <div class="divider"></div>

        {{-- Items --}}
        <table>
            <thead>
                <tr>
                    <th style="text-align: left;">Item</th>
                    <th style="text-align: center;">Qty</th>
                    <th class="text-end">Price</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                    <tr>
                        <td style="text-align: left;">
                            {{ $item->product_name }}
                        </td>
                        <td style="text-align: center;">{{ (float) $item->quantity }}</td>
                        <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        {{-- Totals --}}
        <div class="meta-row">
            <span>Subtotal:</span>
            <span>{{ number_format($sale->subtotal, 2) }}</span>
        </div>
        @if($sale->order_discount_total > 0 || $sale->line_discount_total > 0)
            <div class="meta-row">
                <span>Discount:</span>
                <span>-{{ number_format($sale->order_discount_total + $sale->line_discount_total, 2) }}</span>
            </div>
        @endif
        <div class="meta-row fw-bold" style="font-size: 1.1em; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 0; margin: 4px 0;">
            <span>TOTAL:</span>
            <span>{{ number_format($sale->grand_total, 2) }}</span>
        </div>
        <div class="meta-row">
            <span>Paid:</span>
            <span>{{ number_format($sale->paid_total, 2) }}</span>
        </div>
        @if($sale->due_total > 0)
            <div class="meta-row fw-bold">
                <span>Due:</span>
                <span>{{ number_format($sale->due_total, 2) }}</span>
            </div>
        @endif

        {{-- Payment Method Breakdown --}}
        @if($sale->payments->count() > 0)
            <div class="divider"></div>
            @foreach($sale->payments as $p)
                <div class="meta-row" style="font-size: 0.85em;">
                    <span>Paid via {{ ucfirst($p->method) }}:</span>
                    <span>{{ number_format($p->amount, 2) }}</span>
                </div>
            @endforeach
        @endif

        <div class="divider"></div>

        <div class="barcode-box">
            *{{ $sale->invoice_number }}*
        </div>

        <div class="text-center" style="font-size: 0.85em; margin-top: 6px;">
            Thank you for shopping with us!<br>
            Please visit again.
        </div>
    </div>

    @if($autoPrint)
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            });
        </script>
    @endif
</body>
</html>
