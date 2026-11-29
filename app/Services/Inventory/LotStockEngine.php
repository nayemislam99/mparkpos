<?php

namespace App\Services\Inventory;

use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SaleItemLot;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LotStockEngine
{
    /**
     * Record a stock-in entry by creating a product lot.
     */
    public function recordStockIn(
        Company $company,
        int $branchId,
        Product|int $product,
        float $quantity,
        float $costPrice,
        ?float $salePrice = null,
        ?string $lotNumber = null,
        ?Carbon $expiryDate = null,
        ?Purchase $purchase = null,
        ?PurchaseItem $purchaseItem = null,
        ?Carbon $receivedDate = null,
        ?int $variationId = null
    ): ProductLot {
        $productId = $product instanceof Product ? $product->id : (int) $product;
        $productModel = $product instanceof Product ? $product : Product::findOrFail($productId);

        $finalSalePrice = ($salePrice !== null && $salePrice > 0)
            ? (float) $salePrice
            : (float) $productModel->sale_price;

        if (empty($lotNumber)) {
            $dateStr = now()->format('Ymd');
            $randomStr = strtoupper(substr(uniqid(), -5));
            $lotNumber = "LOT-{$dateStr}-{$randomStr}";
        }

        $receivedDate = $receivedDate ?? ($purchase ? Carbon::parse($purchase->purchase_date) : now());

        return ProductLot::create([
            'company_id' => $company->id,
            'branch_id' => $branchId,
            'product_id' => $productId,
            'variation_id' => $variationId,
            'purchase_id' => $purchase?->id,
            'purchase_item_id' => $purchaseItem?->id,
            'lot_number' => $lotNumber,
            'cost_price' => $costPrice,
            'sale_price' => $finalSalePrice,
            'initial_quantity' => $quantity,
            'current_quantity' => $quantity,
            'expiry_date' => $expiryDate,
            'received_date' => $receivedDate,
            'status' => 'active',
        ]);
    }

    /**
     * Deduct stock using FIFO (First-In, First-Out) across active lots.
     *
     * @return array<int, array{lot_id: int, lot_number: string, quantity: float, cost_price: float, sale_price: float}>
     */
    public function deductFifo(
        Company $company,
        int $branchId,
        int $productId,
        float $quantityToDeduct,
        ?float $preferredSalePrice = null
    ): array {
        if ($quantityToDeduct <= 0) {
            return [];
        }

        // Query active lots ordered by FIFO (received_date asc, id asc)
        $query = ProductLot::where('company_id', $company->id)
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->where('current_quantity', '>', 0)
            ->lockForUpdate();

        if ($preferredSalePrice !== null && $preferredSalePrice > 0) {
            $hasMatchingPrice = (clone $query)->where('sale_price', $preferredSalePrice)->exists();
            if ($hasMatchingPrice) {
                $query->where('sale_price', $preferredSalePrice);
            }
        }

        $lots = $query->orderBy('received_date', 'asc')->orderBy('id', 'asc')->get();

        $allocations = [];
        $remainingNeed = $quantityToDeduct;

        foreach ($lots as $lot) {
            if ($remainingNeed <= 0) {
                break;
            }

            $currentStockInLot = (float) $lot->current_quantity;
            $take = min($currentStockInLot, $remainingNeed);
            $newQuantity = round($currentStockInLot - $take, 3);

            $lot->current_quantity = $newQuantity;
            if ($newQuantity <= 0) {
                $lot->status = 'exhausted';
                $lot->current_quantity = 0.000;
            }
            $lot->save();

            $allocations[] = [
                'lot_id' => (int) $lot->id,
                'lot_number' => $lot->lot_number,
                'quantity' => $take,
                'cost_price' => (float) $lot->cost_price,
                'sale_price' => (float) $lot->sale_price,
            ];

            $remainingNeed = round($remainingNeed - $take, 3);
        }

        // Fallback for legacy seeded products that do not have lot records yet
        if ($remainingNeed > 0) {
            $product = Product::find($productId);
            if ($product) {
                $cost = (float) $product->cost_price;
                $sale = (float) $product->sale_price;
                $dateStr = now()->format('Ymd');
                $randomStr = strtoupper(substr(uniqid(), -5));

                $fallbackLot = ProductLot::create([
                    'company_id' => $company->id,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'lot_number' => "LOT-SYS-{$dateStr}-{$randomStr}",
                    'cost_price' => $cost,
                    'sale_price' => $sale,
                    'initial_quantity' => $remainingNeed,
                    'current_quantity' => 0.000,
                    'received_date' => now(),
                    'status' => 'exhausted',
                ]);

                $allocations[] = [
                    'lot_id' => (int) $fallbackLot->id,
                    'lot_number' => $fallbackLot->lot_number,
                    'quantity' => $remainingNeed,
                    'cost_price' => $cost,
                    'sale_price' => $sale,
                ];
            }
        }

        return $allocations;
    }

    /**
     * Record lot breakdown for a sale line item.
     */
    public function recordSaleItemLots(
        int $companyId,
        int $saleId,
        int $saleItemId,
        int $productId,
        array $allocations
    ): void {
        foreach ($allocations as $alloc) {
            SaleItemLot::create([
                'company_id' => $companyId,
                'sale_id' => $saleId,
                'sale_item_id' => $saleItemId,
                'product_lot_id' => $alloc['lot_id'],
                'product_id' => $productId,
                'quantity' => $alloc['quantity'],
                'cost_price' => $alloc['cost_price'],
                'sale_price' => $alloc['sale_price'],
            ]);
        }
    }

    /**
     * Get sale price tiers for products at a branch.
     * When multiple lots have the SAME sale price, they are combined as ONE single entry.
     * When lots have DIFFERENT sale prices, distinct price options are returned.
     */
    public function getSalePriceTiers(Company $company, int $branchId, ?int $productId = null): Collection
    {
        $query = ProductLot::where('company_id', $company->id)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->where('current_quantity', '>', 0)
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->select([
                'product_id',
                'sale_price',
                DB::raw('COALESCE(SUM(current_quantity), 0) as total_stock'),
                DB::raw('COUNT(id) as lot_count'),
                DB::raw('MIN(received_date) as oldest_lot_date'),
            ])
            ->groupBy('product_id', 'sale_price')
            ->orderBy('sale_price', 'asc');

        return $query->get();
    }
}
