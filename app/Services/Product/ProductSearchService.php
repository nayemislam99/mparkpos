<?php

namespace App\Services\Product;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductSearchService
{
    /**
     * Search products and variations across multiple criteria.
     *
     * @param  Company  $company
     * @param  array{
     *     q?: string,
     *     branch_id?: int|string|null,
     *     use_last_price?: bool,
     *     exact?: bool,
     *     only_in_stock?: bool,
     *     limit?: int
     * }  $options
     * @return Collection<int, array<string, mixed>>
     */
    public function search(Company $company, array $options = []): Collection
    {
        $queryTerm = trim((string) ($options['q'] ?? ''));
        $branchId = ! empty($options['branch_id']) ? (int) $options['branch_id'] : null;
        $useLastPrice = (bool) ($options['use_last_price'] ?? false);
        $isExact = (bool) ($options['exact'] ?? false);
        $onlyInStock = (bool) ($options['only_in_stock'] ?? false);
        $limit = max(1, min((int) ($options['limit'] ?? 25), 60));

        if ($queryTerm === '' && empty($options['all'])) {
            return collect();
        }

        // Build query for Products
        $query = Product::query()
            ->where('products.company_id', $company->id)
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->leftJoin('product_categories', function ($join): void {
                $join->on('product_categories.id', '=', 'products.category_id')
                    ->on('product_categories.company_id', '=', 'products.company_id');
            })
            ->leftJoin('brands', function ($join): void {
                $join->on('brands.id', '=', 'products.brand_id')
                    ->on('brands.company_id', '=', 'products.company_id');
            })
            ->leftJoin('unit_types', function ($join): void {
                $join->on('unit_types.id', '=', 'products.unit_id')
                    ->on('unit_types.company_id', '=', 'products.company_id');
            })
            ->leftJoin('branch_stocks', function ($join) use ($company, $branchId): void {
                $join->on('branch_stocks.product_id', '=', 'products.id')
                    ->where('branch_stocks.company_id', '=', $company->id);

                if (! empty($branchId)) {
                    $join->where('branch_stocks.branch_id', '=', $branchId);
                }
            })
            ->select([
                'products.id',
                'products.name',
                'products.sku',
                'products.barcode',
                'products.sale_price',
                'products.cost_price',
                'products.track_stock',
                'products.alert_quantity',
                'products.image',
                'products.product_type',
                DB::raw('COALESCE(brands.name, products.brand) as brand_name'),
                'product_categories.name as category_name',
                DB::raw('COALESCE(unit_types.name, products.unit) as unit_name'),
                DB::raw('COALESCE(SUM(branch_stocks.quantity), 0) as current_stock'),
            ])
            ->groupBy([
                'products.id',
                'products.name',
                'products.sku',
                'products.barcode',
                'products.sale_price',
                'products.cost_price',
                'products.track_stock',
                'products.alert_quantity',
                'products.image',
                'products.product_type',
                'brands.name',
                'products.brand',
                'product_categories.name',
                'unit_types.name',
                'products.unit',
            ]);

        if ($queryTerm !== '') {
            if ($isExact) {
                // Exact scan match by Barcode or SKU
                $query->where(function ($sub) use ($queryTerm): void {
                    $sub->where('products.barcode', $queryTerm)
                        ->orWhere('products.sku', $queryTerm);
                });
            } else {
                // Fuzzy/partial match
                $query->where(function ($sub) use ($queryTerm): void {
                    $sub->where('products.barcode', $queryTerm)
                        ->orWhere('products.sku', $queryTerm)
                        ->orWhere('products.barcode', 'like', "%{$queryTerm}%")
                        ->orWhere('products.sku', 'like', "%{$queryTerm}%")
                        ->orWhere('products.name', 'like', "%{$queryTerm}%")
                        ->orWhere('brands.name', 'like', "%{$queryTerm}%")
                        ->orWhere('products.brand', 'like', "%{$queryTerm}%")
                        ->orWhere('product_categories.name', 'like', "%{$queryTerm}%");
                });
            }
        }

        if ($onlyInStock) {
            $query->havingRaw('COALESCE(SUM(branch_stocks.quantity), 0) > 0');
        }

        $products = $query->limit($limit)->get();

        // Variations matching
        $variationMatches = collect();
        if ($queryTerm !== '') {
            $vQuery = DB::table('product_variations')
                ->join('products', 'products.id', '=', 'product_variations.product_id')
                ->leftJoin('branch_stocks', function ($join) use ($company, $branchId): void {
                    $join->on('branch_stocks.product_id', '=', 'products.id')
                        ->where('branch_stocks.company_id', '=', $company->id);

                    if (! empty($branchId)) {
                        $join->where('branch_stocks.branch_id', '=', $branchId);
                    }
                })
                ->where('product_variations.company_id', $company->id)
                ->where('products.company_id', $company->id)
                ->where('products.is_active', true)
                ->whereNull('products.deleted_at')
                ->select([
                    'product_variations.id as variation_id',
                    'product_variations.product_id',
                    'product_variations.name as variation_name',
                    'product_variations.barcode as variation_barcode',
                    'product_variations.sku as variation_sku',
                    'product_variations.cost_price as variation_cost_price',
                    'product_variations.sale_price as variation_sale_price',
                    'products.name as product_name',
                    'products.unit',
                    DB::raw('COALESCE(SUM(branch_stocks.quantity), 0) as current_stock'),
                ])
                ->groupBy([
                    'product_variations.id',
                    'product_variations.product_id',
                    'product_variations.name',
                    'product_variations.barcode',
                    'product_variations.sku',
                    'product_variations.cost_price',
                    'product_variations.sale_price',
                    'products.name',
                    'products.unit',
                ]);

            if ($isExact) {
                $vQuery->where(function ($sub) use ($queryTerm): void {
                    $sub->where('product_variations.barcode', $queryTerm)
                        ->orWhere('product_variations.sku', $queryTerm);
                });
            } else {
                $vQuery->where(function ($sub) use ($queryTerm): void {
                    $sub->where('product_variations.barcode', 'like', "%{$queryTerm}%")
                        ->orWhere('product_variations.sku', 'like', "%{$queryTerm}%")
                        ->orWhere('product_variations.name', 'like', "%{$queryTerm}%");
                });
            }

            if ($onlyInStock) {
                $vQuery->havingRaw('COALESCE(SUM(branch_stocks.quantity), 0) > 0');
            }

            $variationMatches = $vQuery->limit(15)->get();
        }

        // Fetch latest purchase prices for these products if available
        $productIds = $products->pluck('id')->merge($variationMatches->pluck('product_id'))->unique()->values();
        $latestPrices = collect();

        if ($productIds->isNotEmpty() && Schema::hasTable('purchase_items')) {
            $latestPrices = DB::table('purchase_items')
                ->where('company_id', $company->id)
                ->whereIn('product_id', $productIds)
                ->whereNull('deleted_at')
                ->select('product_id', 'purchase_price', 'id')
                ->orderByDesc('id')
                ->get()
                ->unique('product_id')
                ->keyBy('product_id');
        }

        $formatted = $products->map(function ($p) use ($latestPrices, $useLastPrice) {
            $lastItemPrice = isset($latestPrices[$p->id]) ? (float) $latestPrices[$p->id]->purchase_price : null;
            $effectiveCost = ($useLastPrice && $lastItemPrice !== null) ? $lastItemPrice : (float) $p->cost_price;

            return [
                'id' => (int) $p->id,
                'variation_id' => null,
                'name' => $p->name,
                'sku' => $p->sku ?: '—',
                'barcode' => $p->barcode ?: '—',
                'brand' => $p->brand_name ?: '—',
                'category' => $p->category_name ?: '—',
                'unit' => $p->unit_name ?: 'pcs',
                'sale_price' => (float) $p->sale_price,
                'cost_price' => (float) $p->cost_price,
                'last_purchase_price' => $lastItemPrice !== null ? $lastItemPrice : (float) $p->cost_price,
                'effective_price' => $effectiveCost,
                'stock' => (float) $p->current_stock,
                'track_stock' => (bool) $p->track_stock,
                'alert_quantity' => (float) $p->alert_quantity,
                'image' => $p->image ? asset($p->image) : null,
                'product_type' => $p->product_type,
                'is_variation' => false,
            ];
        });

        // Add variation items
        foreach ($variationMatches as $v) {
            $lastItemPrice = isset($latestPrices[$v->product_id]) ? (float) $latestPrices[$v->product_id]->purchase_price : null;
            $effectiveCost = ($useLastPrice && $lastItemPrice !== null) ? $lastItemPrice : (float) $v->variation_cost_price;

            $formatted->push([
                'id' => (int) $v->product_id,
                'variation_id' => (int) $v->variation_id,
                'name' => "{$v->product_name} ({$v->variation_name})",
                'sku' => $v->variation_sku ?: '—',
                'barcode' => $v->variation_barcode ?: '—',
                'brand' => '—',
                'category' => '—',
                'unit' => $v->unit ?: 'pcs',
                'sale_price' => (float) $v->variation_sale_price,
                'cost_price' => (float) $v->variation_cost_price,
                'last_purchase_price' => $lastItemPrice !== null ? $lastItemPrice : (float) $v->variation_cost_price,
                'effective_price' => $effectiveCost,
                'stock' => (float) $v->current_stock,
                'track_stock' => true,
                'alert_quantity' => 0.0,
                'image' => null,
                'product_type' => 'variable',
                'is_variation' => true,
            ]);
        }

        return $formatted->values();
    }
}
