<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\Inventory\LotStockEngine;
use App\Services\Pos\TenantContext;
use App\Services\Product\ProductSearchService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
        private ProductSearchService $searchService,
        private LotStockEngine $lotEngine,
    ) {}

    /**
     * Display a listing of purchases / stock-ins.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.view'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));
        $type = $request->query('type'); // general, ownstock, opening, null
        $branchId = $user->isBranchUser() && $user->branch_id
            ? $user->branch_id
            : $request->query('branch_id');
        $supplierId = $request->query('supplier_id');
        $search = trim((string) $request->query('q', ''));
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = Purchase::query()
            ->where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($type, fn ($q) => $q->where('purchase_type', $type))
            ->when($startDate, fn ($q) => $q->whereDate('purchase_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('purchase_date', '<=', $endDate))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->with(['supplier', 'branch', 'creator', 'items.product'])
            ->latest('purchase_date')
            ->latest('id');

        $purchases = $query->paginate(20)->withQueryString();

        $branches = $this->tenant->accessibleBranches($company, $user);
        $suppliers = Supplier::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();

        // Summary statistics
        $stats = [
            'total_purchases' => (float) Purchase::where('company_id', $company->id)->sum('total_amount'),
            'general_count' => Purchase::where('company_id', $company->id)->where('purchase_type', 'general')->count(),
            'ownstock_count' => Purchase::where('company_id', $company->id)->where('purchase_type', 'ownstock')->count(),
            'opening_count' => Purchase::where('company_id', $company->id)->where('purchase_type', 'opening')->count(),
        ];

        return view('admin.purchases.index', compact('purchases', 'branches', 'suppliers', 'branchId', 'type', 'search', 'stats'));
    }

    /**
     * Export filtered purchases as a combined PDF report.
     */
    public function exportPdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.view'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));
        $type = $request->query('type');
        $branchId = $user->isBranchUser() && $user->branch_id
            ? $user->branch_id
            : $request->query('branch_id');
        $supplierId = $request->query('supplier_id');
        $search = trim((string) $request->query('q', ''));
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = Purchase::query()
            ->where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($type, fn ($q) => $q->where('purchase_type', $type))
            ->when($startDate, fn ($q) => $q->whereDate('purchase_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('purchase_date', '<=', $endDate))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->with(['supplier', 'branch', 'creator', 'items.product'])
            ->latest('purchase_date')
            ->latest('id');

        $purchases = $query->get();

        $totals = [
            'total_amount' => (float) $purchases->sum('total_amount'),
            'paid_amount' => (float) $purchases->sum('paid_amount'),
            'due_amount' => (float) $purchases->sum('due_amount'),
        ];

        $filterBranchName = $branchId ? Branch::find($branchId)?->name : null;
        $filterSupplierName = $supplierId ? Supplier::find($supplierId)?->name : null;
        $filters = $request->only(['type', 'branch_id', 'supplier_id', 'start_date', 'end_date', 'q']);

        $options = new \Dompdf\Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new \Dompdf\Dompdf($options);
        $html = view('admin.purchases.export-pdf', compact(
            'purchases',
            'totals',
            'company',
            'user',
            'filters',
            'filterBranchName',
            'filterSupplierName'
        ))->render();

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'purchases_combined_report_' . date('Y_m_d_His') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Show the form for creating a new stock in / purchase.
     */
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.create'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));

        $branches = $this->tenant->accessibleBranches($company, $user);
        $suppliers = Supplier::where('company_id', $company->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $defaultBranchId = $user->isBranchUser() && $user->branch_id
            ? $user->branch_id
            : ($branches->first()?->id ?? null);

        // Generate next invoice number
        $todayStr = now()->format('Ymd');
        $todayCount = Purchase::where('company_id', $company->id)
            ->whereDate('created_at', today())
            ->count();
        $nextInvoiceNo = 'PUR-' . $todayStr . '-' . str_pad((string) ($todayCount + 1), 4, '0', STR_PAD_LEFT);

        return view('admin.purchases.create', compact('branches', 'suppliers', 'defaultBranchId', 'nextInvoiceNo'));
    }

    /**
     * Store a newly created purchase in storage.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.create'), 403);

        $company = $this->tenant->company($user, $request->input('company_id'));
        $purchaseType = $request->input('purchase_type', 'general');

        $validated = $request->validate([
            'purchase_type' => ['required', 'string', Rule::in(['general', 'ownstock', 'opening'])],
            'supplier_id' => [
                Rule::requiredIf($purchaseType === 'general'),
                'nullable',
                Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('company_id', $company->id)),
            ],
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('company_id', $company->id)),
            ],
            'invoice_no' => [
                'required',
                'string',
                'max:100',
                Rule::unique('purchases')->where(fn ($q) => $q->where('company_id', $company->id)->whereNull('deleted_at')),
            ],
            'purchase_date' => ['required', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', Rule::in(['cash', 'bank', 'mobile_banking', 'cheque'])],
            'payment_account' => ['nullable', 'string', 'max:100'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->where(fn ($q) => $q->where('company_id', $company->id)),
            ],
            'items.*.variation_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ]);

        $purchase = DB::transaction(function () use ($validated, $company, $user, $purchaseType) {
            // Calculate item subtotals
            $subtotal = 0.00;
            foreach ($validated['items'] as $item) {
                $subtotal += ((float) $item['quantity']) * ((float) $item['purchase_price']);
            }

            $discount = (float) ($validated['discount_amount'] ?? 0.00);
            $tax = (float) ($validated['tax_amount'] ?? 0.00);
            $shipping = (float) ($validated['shipping_cost'] ?? 0.00);
            $totalAmount = max(0, $subtotal - $discount + $tax + $shipping);

            $supplier = null;
            $previousDue = 0.00;
            $paidAmount = 0.00;
            $dueAmount = 0.00;
            $paymentStatus = 'paid';

            if ($purchaseType === 'general' && ! empty($validated['supplier_id'])) {
                /** @var Supplier $supplier */
                $supplier = Supplier::where('company_id', $company->id)->findOrFail($validated['supplier_id']);
                $previousDue = (float) $supplier->calculated_balance;
                $paidAmount = (float) ($validated['paid_amount'] ?? 0.00);
                $dueAmount = max(0, $totalAmount - $paidAmount);
                $paymentStatus = $paidAmount >= $totalAmount ? 'paid' : ($paidAmount > 0 ? 'partial' : 'due');
            }

            $purchase = Purchase::create([
                'company_id' => $company->id,
                'branch_id' => $validated['branch_id'],
                'supplier_id' => $purchaseType === 'general' ? ($validated['supplier_id'] ?? null) : null,
                'created_by' => $user->id,
                'invoice_no' => $validated['invoice_no'],
                'purchase_type' => $purchaseType,
                'purchase_date' => Carbon::parse($validated['purchase_date']),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'shipping_cost' => $shipping,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'previous_due' => $previousDue,
                'payment_status' => $paymentStatus,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'payment_account' => $validated['payment_account'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'status' => 'received',
                'note' => $validated['note'] ?? null,
            ]);

            // Save purchase items & increment branch stock
            foreach ($validated['items'] as $item) {
                $qty = (float) $item['quantity'];
                $pPrice = (float) $item['purchase_price'];
                $sPrice = ! empty($item['selling_price']) ? (float) $item['selling_price'] : null;
                $itemSubtotal = $qty * $pPrice;

                $purchaseItem = PurchaseItem::create([
                    'company_id' => $company->id,
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'variation_id' => $item['variation_id'] ?? null,
                    'quantity' => $qty,
                    'purchase_price' => $pPrice,
                    'selling_price' => $sPrice,
                    'subtotal' => $itemSubtotal,
                    'batch_no' => $item['batch_no'] ?? null,
                    'expiry_date' => ! empty($item['expiry_date']) ? Carbon::parse($item['expiry_date']) : null,
                ]);

                // Create lot for this stock-in item
                $this->lotEngine->recordStockIn(
                    company: $company,
                    branchId: (int) $validated['branch_id'],
                    product: $item['product_id'],
                    quantity: $qty,
                    costPrice: $pPrice,
                    salePrice: $sPrice,
                    lotNumber: $item['batch_no'] ?? null,
                    expiryDate: ! empty($item['expiry_date']) ? Carbon::parse($item['expiry_date']) : null,
                    purchase: $purchase,
                    purchaseItem: $purchaseItem,
                    receivedDate: Carbon::parse($validated['purchase_date']),
                    variationId: $item['variation_id'] ?? null,
                );

                // Increment branch stock
                $branchStock = BranchStock::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'branch_id' => $validated['branch_id'],
                        'product_id' => $item['product_id'],
                    ],
                    ['quantity' => 0]
                );
                $branchStock->increment('quantity', $qty);
                $branchStock->refresh();

                // Record stock movement for ledger
                DB::table('stock_movements')->insert([
                    'company_id' => $company->id,
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $item['product_id'],
                    'sale_id' => null,
                    'created_by' => $user->id,
                    'movement_type' => 'purchase',
                    'quantity_delta' => $qty,
                    'balance_after' => $branchStock->quantity,
                    'note' => "Purchase #{$purchase->invoice_no}" . (! empty($item['batch_no']) ? " (Batch: {$item['batch_no']})" : ''),
                    'created_at' => now(),
                ]);

                // Update product cost_price and sale_price if positive
                $productUpdates = [];
                if ($pPrice > 0) {
                    $productUpdates['cost_price'] = $pPrice;
                }
                if ($sPrice !== null && $sPrice > 0) {
                    $productUpdates['sale_price'] = $sPrice;
                }
                if (! empty($productUpdates)) {
                    Product::where('id', $item['product_id'])->where('company_id', $company->id)->update($productUpdates);
                }
            }

            // Record supplier payment if general and paid amount > 0
            if ($purchaseType === 'general' && $supplier && $paidAmount > 0) {
                SupplierPayment::create([
                    'company_id' => $company->id,
                    'branch_id' => $validated['branch_id'],
                    'supplier_id' => $supplier->id,
                    'purchase_id' => $purchase->id,
                    'paid_by' => $user->id,
                    'type' => 'instant_payment',
                    'amount' => $paidAmount,
                    'method' => $validated['payment_method'] ?? 'cash',
                    'reference_no' => $validated['reference_no'] ?? null,
                    'note' => "Instant payment for Purchase #{$purchase->invoice_no}",
                    'paid_at' => Carbon::parse($validated['purchase_date']),
                ]);
            }

            return $purchase;
        });

        $message = "Stock In ({$purchase->type_label}) #{$purchase->invoice_no} saved successfully.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('purchases.show', $purchase),
                'purchase' => $purchase,
            ]);
        }

        return redirect()->route('purchases.show', $purchase)->with('success', $message);
    }

    /**
     * Show details of a specific purchase / stock in.
     */
    public function show(Purchase $purchase, Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.view'), 403);
        abort_unless($user->canAccessCompany($purchase->company_id), 403);

        $purchase->load(['company', 'branch', 'supplier', 'creator', 'items.product', 'items.variation', 'payments']);

        return view('admin.purchases.show', compact('purchase'));
    }

    /**
     * Delete a purchase and revert branch stock.
     */
    public function destroy(Purchase $purchase, Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('purchases.delete'), 403);
        abort_unless($user->canAccessCompany($purchase->company_id), 403);

        DB::transaction(function () use ($purchase) {
            // Revert branch stock for each item
            foreach ($purchase->items as $item) {
                BranchStock::where('company_id', $purchase->company_id)
                    ->where('branch_id', $purchase->branch_id)
                    ->where('product_id', $item->product_id)
                    ->decrement('quantity', $item->quantity);
            }

            // Delete associated supplier payments for this purchase
            SupplierPayment::where('purchase_id', $purchase->id)->delete();

            // Delete items and purchase
            $purchase->items()->delete();
            $purchase->delete();
        });

        return redirect()->route('purchases.index')->with('success', "Purchase #{$purchase->invoice_no} deleted successfully and stock reverted.");
    }

    /**
     * Get live supplier balance details (for AJAX call in purchase form).
     */
    public function supplierBalance(Supplier $supplier, Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canAccessCompany($supplier->company_id), 403);

        $balance = (float) $supplier->calculated_balance;
        $isDue = $balance > 0;
        $isAdvance = $balance < 0;

        $formatted = '৳ ' . number_format(abs($balance), 2);
        if ($isDue) {
            $formatted .= ' (Due)';
        } elseif ($isAdvance) {
            $formatted .= ' (Advance)';
        } else {
            $formatted .= ' (Clear)';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'company_name' => $supplier->company_name,
                'code' => $supplier->code,
                'phone' => $supplier->phone,
                'address' => $supplier->address,
                'city' => $supplier->city,
                'opening_balance' => (float) $supplier->opening_balance,
                'advance_balance' => (float) $supplier->advance_balance,
                'due_limit' => (float) $supplier->due_limit,
                'calculated_balance' => $balance,
                'is_due' => $isDue,
                'is_advance' => $isAdvance,
                'formatted_balance' => $formatted,
            ],
        ]);
    }
}
