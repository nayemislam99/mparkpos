<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\StockAdjustment;
use App\Models\StockDamage;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * Helper to resolve tenant company and user branch constraint.
     */
    protected function getTenantContext(): array
    {
        $user = auth()->user();
        $company = $user->company;
        $isBranchUser = $user->isBranchUser() && ! empty($user->branch_id);
        $userBranchId = $isBranchUser ? (int) $user->branch_id : null;

        return [$user, $company, $isBranchUser, $userBranchId];
    }

    /**
     * 1. Stock list: Batch / Lot-wise stock list.
     */
    public function stockList(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $productId = $request->filled('product_id') ? (int) $request->product_id : null;
        $expiryFilter = $request->input('expiry_filter', 'all');
        $stockFilter = $request->input('stock_filter', 'all');
        $search = trim((string) $request->input('q', ''));

        $query = ProductLot::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($stockFilter === 'in_stock', fn ($q) => $q->where('current_quantity', '>', 0))
            ->when($stockFilter === 'exhausted', fn ($q) => $q->where('current_quantity', '<=', 0))
            ->when($expiryFilter === 'expired', fn ($q) => $q->whereNotNull('expiry_date')->whereDate('expiry_date', '<', now()->toDateString()))
            ->when($expiryFilter === 'expiring_soon', fn ($q) => $q->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString()))
            ->when($expiryFilter === 'fresh', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('expiry_date')->orWhereDate('expiry_date', '>', now()->addDays(30)->toDateString())))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('lot_number', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($pq) use ($search): void {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                                ->orWhere('barcode', 'like', "%{$search}%");
                        });
                });
            })
            ->with(['product.unitType', 'product.category', 'product.brandModel', 'branch', 'purchase'])
            ->latest('id');

        // Stats calculation
        $baseStatsQuery = ProductLot::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $totalBatches = (clone $baseStatsQuery)->count();
        $totalInStockQty = (float) (clone $baseStatsQuery)->sum('current_quantity');
        $totalValuation = (float) (clone $baseStatsQuery)->selectRaw('SUM(current_quantity * cost_price) as val')->value('val') ?? 0.00;
        $expiringBatchesCount = (clone $baseStatsQuery)
            ->where('current_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->count();

        $lots = $query->paginate(20)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode']);

        return view('admin.inventory.stock-list', compact(
            'lots',
            'branches',
            'products',
            'branchId',
            'productId',
            'expiryFilter',
            'stockFilter',
            'search',
            'totalBatches',
            'totalInStockQty',
            'totalValuation',
            'expiringBatchesCount',
            'isBranchUser'
        ));
    }

    /**
     * 2. Product Ledger: Chronological stock movements.
     */
    public function productLedger(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $productId = $request->filled('product_id') ? (int) $request->product_id : null;
        $movementType = $request->input('movement_type', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = trim((string) $request->input('q', ''));

        $query = StockMovement::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($movementType !== 'all', fn ($q) => $q->where('movement_type', $movementType))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('note', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->with(['product.unitType', 'branch', 'creator', 'sale'])
            ->latest('created_at')
            ->latest('id');

        // Inflow / Outflow Summary
        $statsQuery = StockMovement::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate));

        $totalInflow = (float) (clone $statsQuery)->where('quantity_delta', '>', 0)->sum('quantity_delta');
        $totalOutflow = abs((float) (clone $statsQuery)->where('quantity_delta', '<', 0)->sum('quantity_delta'));

        $currentStockTotal = 0;
        if ($productId) {
            $stockQ = BranchStock::where('company_id', $company->id)->where('product_id', $productId);
            if ($branchId) {
                $stockQ->where('branch_id', $branchId);
            }
            $currentStockTotal = (float) $stockQ->sum('quantity');
        }

        $movements = $query->paginate(25)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode']);

        return view('admin.inventory.product-ledger', compact(
            'movements',
            'branches',
            'products',
            'branchId',
            'productId',
            'movementType',
            'startDate',
            'endDate',
            'search',
            'totalInflow',
            'totalOutflow',
            'currentStockTotal',
            'isBranchUser'
        ));
    }

    /**
     * 3. Stock Adjustments: List & Store.
     */
    public function adjustments(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $type = $request->input('type', 'all');
        $search = trim((string) $request->input('q', ''));

        $query = StockAdjustment::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->with(['branch', 'product.unitType', 'lot', 'creator'])
            ->latest('id');

        $adjustments = $query->paginate(20)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode', 'cost_price']);

        $totalAdditions = StockAdjustment::where('company_id', $company->id)->where('type', 'addition')->sum('quantity');
        $totalSubtractions = StockAdjustment::where('company_id', $company->id)->where('type', 'subtraction')->sum('quantity');

        return view('admin.inventory.adjustments', compact(
            'adjustments',
            'branches',
            'products',
            'branchId',
            'type',
            'search',
            'totalAdditions',
            'totalSubtractions',
            'isBranchUser'
        ));
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'product_id' => 'required|exists:products,id',
            'product_lot_id' => 'nullable|exists:product_lots,id',
            'type' => 'required|in:addition,subtraction',
            'quantity' => 'required|numeric|min:0.001',
            'reason' => 'required|string|max:150',
            'note' => 'nullable|string|max:500',
        ]);

        if ($isBranchUser && (int) $validated['branch_id'] !== $userBranchId) {
            return back()->with('error', 'You can only adjust stock for your assigned branch.');
        }

        $branchId = (int) $validated['branch_id'];
        $productId = (int) $validated['product_id'];
        $qty = (float) $validated['quantity'];
        $type = $validated['type'];

        DB::transaction(function () use ($company, $user, $validated, $branchId, $productId, $qty, $type): void {
            $branchStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $branchId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            if ($type === 'subtraction' && $branchStock->quantity < $qty) {
                throw new \Exception("Cannot deduct {$qty} items. Branch currently only has {$branchStock->quantity} in stock.");
            }

            if ($type === 'addition') {
                $branchStock->increment('quantity', $qty);
            } else {
                $branchStock->decrement('quantity', $qty);
            }
            $branchStock->refresh();

            // If a lot was specified, adjust lot current_quantity
            if (! empty($validated['product_lot_id'])) {
                $lot = ProductLot::where('company_id', $company->id)->where('id', $validated['product_lot_id'])->first();
                if ($lot) {
                    if ($type === 'addition') {
                        $lot->increment('current_quantity', $qty);
                        if ($lot->status === 'exhausted' && $lot->current_quantity > 0) {
                            $lot->update(['status' => 'active']);
                        }
                    } else {
                        $lot->decrement('current_quantity', min((float) $lot->current_quantity, $qty));
                        if ($lot->current_quantity <= 0) {
                            $lot->update(['status' => 'exhausted']);
                        }
                    }
                }
            }

            // Create stock adjustment record
            StockAdjustment::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'product_lot_id' => $validated['product_lot_id'] ?? null,
                'type' => $type,
                'quantity' => $qty,
                'reason' => $validated['reason'],
                'note' => $validated['note'] ?? null,
                'created_by' => $user->id,
            ]);

            // Record stock movement
            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'sale_id' => null,
                'created_by' => $user->id,
                'movement_type' => $type === 'addition' ? 'adjustment_add' : 'adjustment_sub',
                'quantity_delta' => $type === 'addition' ? $qty : -$qty,
                'balance_after' => $branchStock->quantity,
                'note' => "Adjustment: {$validated['reason']}" . (! empty($validated['note']) ? " ({$validated['note']})" : ''),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Stock adjustment recorded successfully.');
    }

    /**
     * 4. Stock Transfers: List & Store.
     */
    public function transfers(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $fromBranchId = $request->filled('from_branch_id') ? (int) $request->from_branch_id : null;
        $toBranchId = $request->filled('to_branch_id') ? (int) $request->to_branch_id : null;
        $search = trim((string) $request->input('q', ''));

        $query = StockTransfer::where('company_id', $company->id)
            ->when($fromBranchId, fn ($q) => $q->where('from_branch_id', $fromBranchId))
            ->when($toBranchId, fn ($q) => $q->where('to_branch_id', $toBranchId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('reference_no', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->with(['fromBranch', 'toBranch', 'product.unitType', 'lot', 'creator'])
            ->latest('id');

        $transfers = $query->paginate(20)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode']);

        $totalTransferredQty = StockTransfer::where('company_id', $company->id)->sum('quantity');

        return view('admin.inventory.transfers', compact(
            'transfers',
            'branches',
            'products',
            'fromBranchId',
            'toBranchId',
            'search',
            'totalTransferredQty',
            'isBranchUser'
        ));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $validated = $request->validate([
            'from_branch_id' => 'required|exists:branches,id|different:to_branch_id',
            'to_branch_id' => 'required|exists:branches,id',
            'product_id' => 'required|exists:products,id',
            'product_lot_id' => 'nullable|exists:product_lots,id',
            'quantity' => 'required|numeric|min:0.001',
            'transfer_date' => 'required|date',
            'note' => 'nullable|string|max:500',
        ]);

        if ($isBranchUser && (int) $validated['from_branch_id'] !== $userBranchId) {
            return back()->with('error', 'You can only transfer stock out of your assigned branch.');
        }

        $fromBranchId = (int) $validated['from_branch_id'];
        $toBranchId = (int) $validated['to_branch_id'];
        $productId = (int) $validated['product_id'];
        $qty = (float) $validated['quantity'];

        DB::transaction(function () use ($company, $user, $validated, $fromBranchId, $toBranchId, $productId, $qty): void {
            // Check source branch stock
            $sourceStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $fromBranchId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            if ($sourceStock->quantity < $qty) {
                throw new \Exception("Insufficient stock in source branch. Available: {$sourceStock->quantity}, requested: {$qty}.");
            }

            // Deduct source branch
            $sourceStock->decrement('quantity', $qty);
            $sourceStock->refresh();

            // Increment target branch
            $targetStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $toBranchId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $targetStock->increment('quantity', $qty);
            $targetStock->refresh();

            // If lot specified, transfer lot quantity
            if (! empty($validated['product_lot_id'])) {
                $sourceLot = ProductLot::where('company_id', $company->id)->where('id', $validated['product_lot_id'])->first();
                if ($sourceLot) {
                    $sourceLot->decrement('current_quantity', min((float) $sourceLot->current_quantity, $qty));
                    if ($sourceLot->current_quantity <= 0) {
                        $sourceLot->update(['status' => 'exhausted']);
                    }

                    // Create or increment target lot
                    $targetLot = ProductLot::where('company_id', $company->id)
                        ->where('branch_id', $toBranchId)
                        ->where('product_id', $productId)
                        ->where('lot_number', $sourceLot->lot_number)
                        ->first();

                    if ($targetLot) {
                        $targetLot->increment('current_quantity', $qty);
                        if ($targetLot->status === 'exhausted') {
                            $targetLot->update(['status' => 'active']);
                        }
                    } else {
                        ProductLot::create([
                            'company_id' => $company->id,
                            'branch_id' => $toBranchId,
                            'product_id' => $productId,
                            'variation_id' => $sourceLot->variation_id,
                            'purchase_id' => $sourceLot->purchase_id,
                            'purchase_item_id' => $sourceLot->purchase_item_id,
                            'lot_number' => $sourceLot->lot_number,
                            'cost_price' => $sourceLot->cost_price,
                            'sale_price' => $sourceLot->sale_price,
                            'initial_quantity' => $qty,
                            'current_quantity' => $qty,
                            'expiry_date' => $sourceLot->expiry_date,
                            'received_date' => Carbon::parse($validated['transfer_date']),
                            'status' => 'active',
                        ]);
                    }
                }
            }

            $fromBranch = Branch::find($fromBranchId);
            $toBranch = Branch::find($toBranchId);
            $ref = 'TR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            // Create transfer record
            StockTransfer::create([
                'company_id' => $company->id,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'product_id' => $productId,
                'product_lot_id' => $validated['product_lot_id'] ?? null,
                'quantity' => $qty,
                'reference_no' => $ref,
                'transfer_date' => Carbon::parse($validated['transfer_date']),
                'status' => 'completed',
                'note' => $validated['note'] ?? null,
                'created_by' => $user->id,
            ]);

            // Movement 1: Transfer Out from Source
            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $fromBranchId,
                'product_id' => $productId,
                'sale_id' => null,
                'created_by' => $user->id,
                'movement_type' => 'transfer_out',
                'quantity_delta' => -$qty,
                'balance_after' => $sourceStock->quantity,
                'note' => "Transfer to {$toBranch?->name} [Ref: {$ref}]",
                'created_at' => now(),
            ]);

            // Movement 2: Transfer In to Target
            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $toBranchId,
                'product_id' => $productId,
                'sale_id' => null,
                'created_by' => $user->id,
                'movement_type' => 'transfer_in',
                'quantity_delta' => $qty,
                'balance_after' => $targetStock->quantity,
                'note' => "Received from {$fromBranch?->name} [Ref: {$ref}]",
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Stock transferred between branches successfully.');
    }

    /**
     * 5. Damage / Loss: List & Store.
     */
    public function damages(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $reason = $request->input('reason', 'all');
        $search = trim((string) $request->input('q', ''));

        $query = StockDamage::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($reason !== 'all', fn ($q) => $q->where('reason', $reason))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('note', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->with(['branch', 'product.unitType', 'lot', 'creator'])
            ->latest('id');

        $damages = $query->paginate(20)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode', 'cost_price']);

        $totalDamagedQty = StockDamage::where('company_id', $company->id)->sum('quantity');
        $totalLossValue = StockDamage::where('company_id', $company->id)->sum('loss_value');

        return view('admin.inventory.damages', compact(
            'damages',
            'branches',
            'products',
            'branchId',
            'reason',
            'search',
            'totalDamagedQty',
            'totalLossValue',
            'isBranchUser'
        ));
    }

    public function storeDamage(Request $request): RedirectResponse
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'product_id' => 'required|exists:products,id',
            'product_lot_id' => 'nullable|exists:product_lots,id',
            'quantity' => 'required|numeric|min:0.001',
            'loss_value' => 'nullable|numeric|min:0',
            'reason' => 'required|string|max:150',
            'damage_date' => 'required|date',
            'note' => 'nullable|string|max:500',
        ]);

        if ($isBranchUser && (int) $validated['branch_id'] !== $userBranchId) {
            return back()->with('error', 'You can only record damages for your assigned branch.');
        }

        $branchId = (int) $validated['branch_id'];
        $productId = (int) $validated['product_id'];
        $qty = (float) $validated['quantity'];

        $product = Product::findOrFail($productId);
        $lossValue = ! empty($validated['loss_value']) ? (float) $validated['loss_value'] : ($qty * (float) $product->cost_price);

        DB::transaction(function () use ($company, $user, $validated, $branchId, $productId, $qty, $lossValue): void {
            $branchStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $branchId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            if ($branchStock->quantity < $qty) {
                throw new \Exception("Cannot report damage of {$qty} units. Branch only has {$branchStock->quantity} in stock.");
            }

            $branchStock->decrement('quantity', $qty);
            $branchStock->refresh();

            // Decrement lot if specified
            if (! empty($validated['product_lot_id'])) {
                $lot = ProductLot::where('company_id', $company->id)->where('id', $validated['product_lot_id'])->first();
                if ($lot) {
                    $lot->decrement('current_quantity', min((float) $lot->current_quantity, $qty));
                    if ($lot->current_quantity <= 0) {
                        $lot->update(['status' => 'exhausted']);
                    }
                }
            }

            // Create damage record
            StockDamage::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'product_lot_id' => $validated['product_lot_id'] ?? null,
                'quantity' => $qty,
                'loss_value' => $lossValue,
                'reason' => $validated['reason'],
                'damage_date' => Carbon::parse($validated['damage_date']),
                'note' => $validated['note'] ?? null,
                'created_by' => $user->id,
            ]);

            // Record in stock movements
            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'sale_id' => null,
                'created_by' => $user->id,
                'movement_type' => 'damage',
                'quantity_delta' => -$qty,
                'balance_after' => $branchStock->quantity,
                'note' => "Damage: {$validated['reason']}" . (! empty($validated['note']) ? " ({$validated['note']})" : ''),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Damage / Loss record saved successfully.');
    }

    /**
     * 6. Returns: Customer Sales Returns & Supplier Purchase Returns.
     */
    public function returns(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $activeTab = $request->input('tab', 'customer');
        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);

        $customerReturns = SalesReturn::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['branch', 'product.unitType', 'sale', 'customer', 'creator'])
            ->latest('id')
            ->paginate(15, ['*'], 'c_page')
            ->withQueryString();

        $supplierReturns = PurchaseReturn::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['branch', 'supplier', 'purchase', 'creator'])
            ->latest('id')
            ->paginate(15, ['*'], 's_page')
            ->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'barcode', 'cost_price', 'sale_price']);
        $suppliers = Supplier::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'company_name']);

        $totalCustomerRefunds = SalesReturn::where('company_id', $company->id)->sum('refund_amount');
        $totalSupplierReturns = PurchaseReturn::where('company_id', $company->id)->sum('total_amount');

        return view('admin.inventory.returns', compact(
            'customerReturns',
            'supplierReturns',
            'branches',
            'products',
            'suppliers',
            'activeTab',
            'branchId',
            'totalCustomerRefunds',
            'totalSupplierReturns',
            'isBranchUser'
        ));
    }

    public function storeCustomerReturn(Request $request): RedirectResponse
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'product_id' => 'required|exists:products,id',
            'sale_id' => 'nullable|exists:sales,id',
            'quantity' => 'required|numeric|min:0.001',
            'refund_amount' => 'nullable|numeric|min:0',
            'return_reason' => 'required|string|max:255',
            'return_date' => 'required|date',
        ]);

        $branchId = (int) $validated['branch_id'];
        $productId = (int) $validated['product_id'];
        $qty = (float) $validated['quantity'];
        $refundAmount = ! empty($validated['refund_amount']) ? (float) $validated['refund_amount'] : 0.00;

        DB::transaction(function () use ($company, $user, $validated, $branchId, $productId, $qty, $refundAmount): void {
            $branchStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $branchId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $branchStock->increment('quantity', $qty);
            $branchStock->refresh();

            $sale = ! empty($validated['sale_id']) ? Sale::find($validated['sale_id']) : null;

            SalesReturn::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'sale_id' => $sale?->id,
                'customer_id' => $sale?->customer_id,
                'product_id' => $productId,
                'quantity' => $qty,
                'refund_amount' => $refundAmount,
                'return_reason' => $validated['return_reason'],
                'return_date' => Carbon::parse($validated['return_date']),
                'created_by' => $user->id,
            ]);

            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'sale_id' => $sale?->id,
                'created_by' => $user->id,
                'movement_type' => 'return_customer',
                'quantity_delta' => $qty,
                'balance_after' => $branchStock->quantity,
                'note' => "Customer Return" . ($sale ? " [Invoice: {$sale->invoice_number}]" : '') . " - {$validated['return_reason']}",
                'created_at' => now(),
            ]);
        });

        return redirect()->route('inventory.returns', ['tab' => 'customer'])->with('success', 'Customer sales return recorded successfully.');
    }

    public function storeSupplierReturn(Request $request): RedirectResponse
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_id' => 'nullable|exists:purchases,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.001',
            'total_amount' => 'required|numeric|min:0',
            'refunded_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:500',
            'return_date' => 'required|date',
        ]);

        $branchId = (int) $validated['branch_id'];
        $supplierId = (int) $validated['supplier_id'];
        $productId = (int) $validated['product_id'];
        $qty = (float) $validated['quantity'];
        $totalAmount = (float) $validated['total_amount'];
        $refundedAmount = ! empty($validated['refunded_amount']) ? (float) $validated['refunded_amount'] : 0.00;
        $dueReduced = max(0, $totalAmount - $refundedAmount);

        DB::transaction(function () use ($company, $user, $validated, $branchId, $supplierId, $productId, $qty, $totalAmount, $refundedAmount, $dueReduced): void {
            $branchStock = BranchStock::firstOrCreate(
                ['company_id' => $company->id, 'branch_id' => $branchId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            if ($branchStock->quantity < $qty) {
                throw new \Exception("Insufficient stock in branch to return to supplier. Available: {$branchStock->quantity}, returning: {$qty}.");
            }

            $branchStock->decrement('quantity', $qty);
            $branchStock->refresh();

            $invNo = 'PR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            PurchaseReturn::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'purchase_id' => $validated['purchase_id'] ?? null,
                'created_by' => $user->id,
                'return_invoice' => $invNo,
                'return_date' => Carbon::parse($validated['return_date']),
                'total_amount' => $totalAmount,
                'refunded_amount' => $refundedAmount,
                'due_reduced' => $dueReduced,
                'note' => $validated['note'] ?? null,
            ]);

            DB::table('stock_movements')->insert([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'sale_id' => null,
                'created_by' => $user->id,
                'movement_type' => 'return_supplier',
                'quantity_delta' => -$qty,
                'balance_after' => $branchStock->quantity,
                'note' => "Supplier Return [Invoice: {$invNo}]" . (! empty($validated['note']) ? " - {$validated['note']}" : ''),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('inventory.returns', ['tab' => 'supplier'])->with('success', 'Supplier purchase return recorded successfully.');
    }

    /**
     * 7. API to get active product lots for a product and branch.
     */
    public function getProductLots(Request $request): JsonResponse
    {
        [$user, $company] = $this->getTenantContext();

        $productId = (int) $request->input('product_id');
        $branchId = $request->input('branch_id');

        $query = ProductLot::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->where('current_quantity', '>', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('expiry_date')
            ->orderBy('id');

        $lots = $query->get()->map(fn ($lot) => [
            'id' => $lot->id,
            'lot_number' => $lot->lot_number,
            'current_quantity' => (float) $lot->current_quantity,
            'cost_price' => (float) $lot->cost_price,
            'sale_price' => (float) $lot->sale_price,
            'expiry_date' => $lot->expiry_date ? $lot->expiry_date->format('Y-m-d') : null,
            'is_expired' => $lot->expiry_date ? $lot->expiry_date->isPast() : false,
        ]);

        return response()->json([
            'status' => 'success',
            'lots' => $lots,
        ]);
    }
}
