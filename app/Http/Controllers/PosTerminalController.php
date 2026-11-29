<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\Pos\PosCheckoutService;
use App\Services\Pos\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PosTerminalController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
        private PosCheckoutService $checkout,
    ) {}

    public function page()
    {
        return view('pos.terminal');
    }

    public function context(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $company = $this->tenant->company($user, $request->query('company_id'));
        $branches = $this->tenant->accessibleBranches($company, $user)
            ->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'is_head_office' => (bool) $b->is_head_office,
            ])
            ->values();

        $branch = $this->tenant->branch($company, $user, $request->query('branch_id'));

        return response()->json([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'trade_name' => $company->trade_name,
                'bin' => $company->bin,
                'tin' => $company->tin,
                'phone' => $company->phone,
                'email' => $company->email,
                'address' => $company->address,
            ],
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code,
                'is_head_office' => (bool) $branch->is_head_office,
                'branch_bin' => $branch->branch_bin,
                'phone' => $branch->phone,
                'email' => $branch->email,
                'address' => $branch->address,
            ],
            'companies' => $user->isSuperAdmin()
                ? Company::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'trade_name'])
                : [],
            'branches' => $branches,
            'branch_id' => $branch->id,
            'user' => ['id' => $user->id, 'name' => $user->name],
            'payment_methods' => [
                ['value' => 'cash', 'label' => 'Cash'],
                ['value' => 'card', 'label' => 'Card'],
                ['value' => 'mobile_banking', 'label' => 'Mobile banking'],
                ['value' => 'advance', 'label' => 'Customer Advance'],
            ],
            'categories' => DB::table('product_categories')
                ->where('company_id', $company->id)
                ->whereNull('deleted_at')
                ->orderBy('name')
                ->get(['id', 'name']),
            'brands' => DB::table('products')
                ->where('company_id', $company->id)
                ->whereNotNull('brand')
                ->where('brand', '!=', '')
                ->whereNull('deleted_at')
                ->distinct()
                ->orderBy('brand')
                ->pluck('brand'),
            'permissions' => [
                'discount' => $user->can('sales.discount'),
                'create_customer' => $user->can('customers.create'),
                'collect_due' => $user->can('sales.collect_payment'),
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'branch_id' => ['required', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer'],
            'brand' => ['nullable', 'string', 'max:120'],
        ]);
        $company = $this->tenant->company($user, $data['company_id'] ?? null);
        $branch = $this->tenant->branch($company, $user, $data['branch_id']);
        $term = trim($data['q'] ?? '');

        $query = DB::table('products')
            ->leftJoin('product_categories', function ($join): void {
                $join->on('product_categories.id', '=', 'products.category_id')
                    ->on('product_categories.company_id', '=', 'products.company_id');
            })
            ->leftJoin('branch_stocks', function ($join) use ($branch): void {
                $join->on('branch_stocks.product_id', '=', 'products.id')
                    ->where('branch_stocks.company_id', '=', $branch->company_id)
                    ->where('branch_stocks.branch_id', '=', $branch->id);
            })
            ->where('products.company_id', $company->id)
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->select([
                'products.id', 'products.name', 'products.brand', 'products.sku', 'products.barcode',
                'products.unit', 'products.sale_price', 'products.track_stock',
                'product_categories.name as category',
                DB::raw('COALESCE(branch_stocks.quantity, 0) as stock'),
            ]);

        if (! empty($data['category_id'])) {
            $query->where('products.category_id', $data['category_id']);
        }

        if (! empty($data['brand'])) {
            $query->where('products.brand', $data['brand']);
        }

        if ($term !== '') {
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('products.barcode', $term)
                    ->orWhere('products.sku', $term)
                    ->orWhere('products.name', 'like', $term.'%')
                    ->orWhere('products.name', 'like', '%'.$term.'%')
                    ->orWhere('products.brand', 'like', '%'.$term.'%')
                    ->orWhere('product_categories.name', 'like', '%'.$term.'%');
            });
            $query->orderByRaw("CASE 
                WHEN products.barcode = ? THEN 1 
                WHEN products.sku = ? THEN 2 
                WHEN products.name = ? THEN 3 
                WHEN products.name LIKE ? THEN 4 
                ELSE 5 END", [$term, $term, $term, $term.'%']);
        }

        $products = $query->orderBy('products.name')->limit($term === '' ? 50 : 40)->get();
        $productIds = $products->pluck('id')->all();

        // Check active lots for these products grouped by sale_price
        $lots = DB::table('product_lots')
            ->where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->where('current_quantity', '>', 0)
            ->whereNull('deleted_at')
            ->select([
                'product_id',
                'sale_price',
                DB::raw('SUM(current_quantity) as lot_stock'),
                DB::raw('COUNT(id) as lot_count'),
            ])
            ->groupBy('product_id', 'sale_price')
            ->orderBy('sale_price', 'asc')
            ->get()
            ->groupBy('product_id');

        $resultList = collect();

        foreach ($products as $p) {
            $productLots = $lots->get($p->id);

            if ($productLots && $productLots->isNotEmpty()) {
                // If only 1 price tier across all lots (same price): show as 1 item
                if ($productLots->count() === 1) {
                    $tier = $productLots->first();
                    $pClone = clone $p;
                    $pClone->sale_price = (float) $tier->sale_price;
                    $pClone->stock = (float) $tier->lot_stock;
                    $resultList->push($pClone);
                } else {
                    // Multiple different sale prices: show price-wise entries
                    foreach ($productLots as $tier) {
                        $pClone = clone $p;
                        $pClone->name = "{$p->name} [৳".number_format($tier->sale_price, 2).']';
                        $pClone->sale_price = (float) $tier->sale_price;
                        $pClone->stock = (float) $tier->lot_stock;
                        $resultList->push($pClone);
                    }
                }
            } else {
                // No active lots yet: default product
                $resultList->push($p);
            }
        }

        return response()->json(['data' => $resultList->values()]);
    }

    public function customers(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $company = $this->tenant->company($user, $data['company_id'] ?? null);
        $term = trim($data['q'] ?? '');

        $customers = DB::table('customers')
            ->leftJoin('sales', function ($join): void {
                $join->on('sales.customer_id', '=', 'customers.id')
                    ->on('sales.company_id', '=', 'customers.company_id')
                    ->where('sales.payment_status', '!=', 'paid')
                    ->where('sales.status', '=', 'completed');
            })
            ->where('customers.company_id', $company->id)
            ->where('customers.is_active', true)
            ->whereNull('customers.deleted_at')
            ->when($user->isBranchUser() && $user->branch_id, function ($q) use ($user): void {
                $q->where(function ($sub) use ($user): void {
                    $sub->where('customers.branch_id', $user->branch_id)
                        ->orWhereNull('customers.branch_id');
                });
            })
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $builder) use ($term): void {
                    $builder->where('customers.name', 'like', '%'.$term.'%')
                        ->orWhere('customers.phone', 'like', '%'.$term.'%')
                        ->orWhere('customers.email', 'like', '%'.$term.'%');
                });
            })
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email', 'customers.advance_balance', 'customers.due_limit', 'customers.opening_balance')
            ->orderBy('customers.name')
            ->limit(30)
            ->get([
                'customers.id', 'customers.name', 'customers.phone', 'customers.email',
                'customers.advance_balance', 'customers.due_limit',
                DB::raw('(COALESCE(customers.opening_balance, 0) + COALESCE(SUM(sales.due_total), 0)) as outstanding_due'),
            ]);

        return response()->json(['data' => $customers]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
        ]);
        $company = $this->tenant->company($user, $data['company_id'] ?? null);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('customers', 'phone')->where('company_id', $company->id),
            ],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $now = now();
        $customerId = DB::table('customers')->insertGetId([
            'company_id' => $company->id,
            'branch_id' => $user->isBranchUser() ? $user->branch_id : null,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'data' => DB::table('customers')->where('company_id', $company->id)->where('id', $customerId)->first(),
        ], 201);
    }

    public function dueInvoices(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'customer_id' => ['required', 'integer'],
        ]);
        $company = $this->tenant->company($user, $data['company_id'] ?? null);

        $invoices = DB::table('sales')
            ->where('company_id', $company->id)
            ->where('customer_id', $data['customer_id'])
            ->when($user->isBranchUser() && $user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->where('status', 'completed')
            ->where('due_total', '>', 0)
            ->orderBy('sold_at')
            ->limit(50)
            ->get([
                'id', 'invoice_number', 'sold_at', 'grand_total', 'paid_total', 'due_total',
            ]);

        return response()->json(['data' => $invoices]);
    }

    public function checkout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'branch_id' => ['required', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.discount_type' => ['nullable', Rule::in(['flat', 'percent'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'order_discount_type' => ['nullable', Rule::in(['flat', 'percent'])],
            'order_discount_value' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'payments' => ['sometimes', 'array', 'max:4'],
            'payments.*.amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'payments.*.method' => ['required', Rule::in(['cash', 'card', 'mobile_banking', 'advance'])],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'payment.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'payment.method' => ['required_with:payment.amount', Rule::in(['cash', 'card', 'mobile_banking', 'advance'])],
            'payment.reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        if (isset($data['payments'])) {
            $methods = array_column($data['payments'], 'method');
            if (count($methods) !== count(array_unique($methods))) {
                throw ValidationException::withMessages([
                    'payments' => 'Each payment method can be added only once.',
                ]);
            }
        }
        foreach ($data['items'] as $index => $item) {
            if (($item['discount_type'] ?? 'flat') === 'percent' && (float) ($item['discount_value'] ?? 0) > 100) {
                throw ValidationException::withMessages([
                    "items.{$index}.discount_value" => 'Percentage discounts cannot exceed 100%.',
                ]);
            }
        }
        if (($data['order_discount_type'] ?? 'flat') === 'percent' && (float) ($data['order_discount_value'] ?? 0) > 100) {
            throw ValidationException::withMessages([
                'order_discount_value' => 'Percentage discounts cannot exceed 100%.',
            ]);
        }
        if ((float) ($data['order_discount_value'] ?? 0) > 0) {
            abort_unless($user->can('sales.discount'), 403);
        }
        foreach ($data['items'] as $item) {
            if ((float) ($item['discount_value'] ?? 0) > 0) {
                abort_unless($user->can('sales.discount'), 403);
            }
        }

        $company = $this->tenant->company($user, $data['company_id'] ?? null);
        $branch = $this->tenant->branch($company, $user, $data['branch_id']);

        return response()->json([
            'message' => 'Sale completed.',
            'data' => $this->checkout->checkout($user, $company, $branch, $data),
        ], 201);
    }

    public function collectInvoicePayment(Request $request, int $sale): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'method' => ['required', Rule::in(['cash', 'card', 'mobile_banking'])],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $company = $this->tenant->company($user, $data['company_id'] ?? null);

        $saleRecord = DB::table('sales')
            ->where('company_id', $company->id)
            ->where('id', $sale)
            ->first();

        abort_if(! $saleRecord, 404);
        if ($user->isBranchUser() && $user->branch_id && (int) $saleRecord->branch_id !== (int) $user->branch_id) {
            abort(403, 'You cannot collect payment for another branch.');
        }

        return response()->json([
            'message' => 'Invoice payment recorded.',
            'data' => $this->checkout->collectInvoicePayment($user, $company, $sale, $data),
        ]);
    }
}
