<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Models\UnitType;
use App\Models\User;
use App\Models\Variation;
use App\Services\Csv\CsvService;
use App\Services\Pos\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
        private CsvService $csvService,
    ) {}

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.view'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $brandId = $request->query('brand_id');
        $status = $request->query('status');

        $query = Product::query()
            ->where('company_id', $company->id)
            ->with(['category', 'brandModel', 'unitType', 'branchStocks'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->orderBy('name');

        $products = $query->paginate(25)->withQueryString();

        $categories = ProductCategory::where('company_id', $company->id)->where('is_active', true)->get();
        $brands = Brand::where('company_id', $company->id)->where('is_active', true)->get();

        $stats = [
            'total' => Product::where('company_id', $company->id)->count(),
            'active' => Product::where('company_id', $company->id)->where('is_active', true)->count(),
            'low_stock' => Product::where('company_id', $company->id)
                ->where('track_stock', true)
                ->whereRaw($user->isBranchUser() && $user->branch_id
                    ? '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stocks WHERE branch_stocks.product_id = products.id AND branch_stocks.branch_id = ' . (int) $user->branch_id . ') <= products.alert_quantity'
                    : '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stocks WHERE branch_stocks.product_id = products.id) <= products.alert_quantity')
                ->count(),
        ];

        return view('admin.products.index', compact(
            'company',
            'products',
            'categories',
            'brands',
            'stats',
            'search',
            'categoryId',
            'brandId',
            'status'
        ));
    }

    public function create(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.create'), 403);

        $company = $this->tenant->company($user, $request->query('company_id'));
        $brands = Brand::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $categories = ProductCategory::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $unitTypes = UnitType::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $variations = Variation::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $branches = $this->tenant->accessibleBranches($company, $user);

        return view('admin.products.create', compact(
            'company',
            'brands',
            'categories',
            'unitTypes',
            'variations',
            'branches'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.create'), 403);

        $company = $this->tenant->company($user, $request->input('company_id'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->where('company_id', $company->id)],
            'category_id' => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where('company_id', $company->id)],
            'unit_id' => ['nullable', 'integer', Rule::exists('unit_types', 'id')->where('company_id', $company->id)],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('products', 'sku')->where('company_id', $company->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('company_id', $company->id),
            ],
            'alert_quantity' => ['nullable', 'numeric', 'min:0'],
            'has_warranty' => ['nullable', 'boolean'],
            'discount_status' => ['nullable', 'string', Rule::in(['no', 'flat', 'percent'])],
            'vat_status' => ['nullable', 'boolean'],
            'it_status' => ['nullable', 'boolean'],
            'product_type' => ['nullable', 'string', Rule::in(['simple', 'variable', 'multiple_variation'])],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'alternative_labels' => ['nullable', 'array'],
            'alternative_prices' => ['nullable', 'array'],
            'variations' => ['nullable', 'array'],
            'initial_stock' => ['nullable', 'numeric', 'min:0'],
            'initial_branch_id' => ['nullable', 'integer'],
        ]);

        // Auto-generate SKU / Barcode if blank
        $sku = ! empty($validated['sku'])
            ? $validated['sku']
            : 'SKU-'.strtoupper(Str::random(6));

        $barcode = ! empty($validated['barcode'])
            ? $validated['barcode']
            : (string) rand(100000000000, 999999999999);

        // Handle Image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        // Process alternative prices
        $altPrices = [];
        if (! empty($validated['alternative_labels'])) {
            foreach ($validated['alternative_labels'] as $idx => $label) {
                $price = $validated['alternative_prices'][$idx] ?? null;
                if ($label && $price !== null && $price !== '') {
                    $altPrices[] = [
                        'label' => trim($label),
                        'price' => (float) $price,
                    ];
                }
            }
        }

        // Lookup brand/unit name strings for fallback
        $brandModel = ! empty($validated['brand_id']) ? Brand::find($validated['brand_id']) : null;
        $unitModel = ! empty($validated['unit_id']) ? UnitType::find($validated['unit_id']) : null;

        $product = Product::create([
            'company_id' => $company->id,
            'category_id' => $validated['category_id'] ?? null,
            'brand_id' => $validated['brand_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'name' => $validated['name'],
            'brand' => $brandModel?->name,
            'sku' => $sku,
            'barcode' => $barcode,
            'unit' => $unitModel?->name ?? 'pcs',
            'cost_price' => (float) $validated['cost_price'],
            'sale_price' => (float) $validated['sale_price'],
            'track_stock' => true,
            'is_active' => true,
            'alert_quantity' => (float) ($validated['alert_quantity'] ?? 5),
            'has_warranty' => (bool) ($validated['has_warranty'] ?? false),
            'discount_status' => $validated['discount_status'] ?? 'no',
            'vat_status' => (bool) ($validated['vat_status'] ?? false),
            'it_status' => (bool) ($validated['it_status'] ?? false),
            'product_type' => $validated['product_type'] ?? 'simple',
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'alternative_prices' => $altPrices,
        ]);

        // Process product variations if any
        if (! empty($validated['variations']) && is_array($validated['variations'])) {
            foreach ($validated['variations'] as $v) {
                if (! empty($v['name'])) {
                    ProductVariation::create([
                        'company_id' => $company->id,
                        'product_id' => $product->id,
                        'name' => $v['name'],
                        'cost_price' => (float) ($v['cost_price'] ?? $product->cost_price),
                        'sale_price' => (float) ($v['sale_price'] ?? $product->sale_price),
                        'barcode' => $v['barcode'] ?? ($barcode.'-'.rand(10, 99)),
                        'sku' => $v['sku'] ?? ($sku.'-'.rand(10, 99)),
                    ]);
                }
            }
        }

        // Add initial branch stock if provided
        if (! empty($validated['initial_stock']) && (float) $validated['initial_stock'] > 0) {
            if ($user->isBranchUser() && $user->branch_id) {
                $validated['initial_branch_id'] = $user->branch_id;
            }

            $branchId = ! empty($validated['initial_branch_id'])
                ? $validated['initial_branch_id']
                : Branch::where('company_id', $company->id)->where('is_head_office', true)->value('id');

            if ($branchId) {
                BranchStock::updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'branch_id' => $branchId,
                        'product_id' => $product->id,
                    ],
                    [
                        'quantity' => (float) $validated['initial_stock'],
                    ]
                );
            }
        }

        if ($request->input('action') === 'save_and_add') {
            return redirect()->route('products.create')->with('success', 'Product added. You can add another now.');
        }

        return redirect()->route('products.index')->with('success', 'Product added successfully.');
    }

    public function edit(Request $request, Product $product)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.update'), 403);
        abort_unless($user->canAccessCompany($product->company_id), 404);

        $company = $this->tenant->company($user, $product->company_id);
        $brands = Brand::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $categories = ProductCategory::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $unitTypes = UnitType::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $variations = Variation::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $branches = $this->tenant->accessibleBranches($company, $user);

        return view('admin.products.edit', compact(
            'product',
            'company',
            'brands',
            'categories',
            'unitTypes',
            'variations',
            'branches'
        ));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.update'), 403);
        abort_unless($user->canAccessCompany($product->company_id), 404);

        $company = $this->tenant->company($user, $product->company_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->where('company_id', $company->id)],
            'category_id' => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where('company_id', $company->id)],
            'unit_id' => ['nullable', 'integer', Rule::exists('unit_types', 'id')->where('company_id', $company->id)],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('products', 'sku')->where('company_id', $company->id)->ignore($product->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('company_id', $company->id)->ignore($product->id),
            ],
            'alert_quantity' => ['nullable', 'numeric', 'min:0'],
            'has_warranty' => ['nullable', 'boolean'],
            'discount_status' => ['nullable', 'string', Rule::in(['no', 'flat', 'percent'])],
            'vat_status' => ['nullable', 'boolean'],
            'it_status' => ['nullable', 'boolean'],
            'product_type' => ['nullable', 'string', Rule::in(['simple', 'variable', 'multiple_variation'])],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'alternative_labels' => ['nullable', 'array'],
            'alternative_prices' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $imagePath = $product->image;
        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $altPrices = [];
        if (! empty($validated['alternative_labels'])) {
            foreach ($validated['alternative_labels'] as $idx => $label) {
                $price = $validated['alternative_prices'][$idx] ?? null;
                if ($label && $price !== null && $price !== '') {
                    $altPrices[] = [
                        'label' => trim($label),
                        'price' => (float) $price,
                    ];
                }
            }
        }

        $brandModel = ! empty($validated['brand_id']) ? Brand::find($validated['brand_id']) : null;
        $unitModel = ! empty($validated['unit_id']) ? UnitType::find($validated['unit_id']) : null;

        $product->update([
            'category_id' => $validated['category_id'] ?? null,
            'brand_id' => $validated['brand_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'name' => $validated['name'],
            'brand' => $brandModel?->name ?? $product->brand,
            'sku' => $validated['sku'] ?: $product->sku,
            'barcode' => $validated['barcode'] ?: $product->barcode,
            'unit' => $unitModel?->name ?? $product->unit ?? 'pcs',
            'cost_price' => (float) $validated['cost_price'],
            'sale_price' => (float) $validated['sale_price'],
            'alert_quantity' => (float) ($validated['alert_quantity'] ?? 5),
            'has_warranty' => (bool) ($validated['has_warranty'] ?? false),
            'discount_status' => $validated['discount_status'] ?? 'no',
            'vat_status' => (bool) ($validated['vat_status'] ?? false),
            'it_status' => (bool) ($validated['it_status'] ?? false),
            'product_type' => $validated['product_type'] ?? 'simple',
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'alternative_prices' => $altPrices,
            'is_active' => (bool) ($request->input('is_active', $product->is_active)),
        ]);

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.update'), 403);
        abort_unless($user->canAccessCompany($product->company_id), 404);

        $product->update(['is_active' => ! $product->is_active]);

        $msg = $product->is_active ? 'Product activated successfully.' : 'Product deactivated successfully.';

        return redirect()->route('products.index')->with('success', $msg);
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.delete'), 403);
        abort_unless($user->canAccessCompany($product->company_id), 404);

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }

    public function generateSku(): JsonResponse
    {
        return response()->json([
            'sku' => 'SKU-'.strtoupper(Str::random(8)),
        ]);
    }

    public function generateBarcode(): JsonResponse
    {
        return response()->json([
            'barcode' => (string) rand(100000000000, 999999999999),
        ]);
    }

    public function uploadCsvView(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.create'), 403);

        $company = $this->tenant->company($user);
        $categories = ProductCategory::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $unitTypes = UnitType::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();

        return view('admin.products.upload-csv', compact('company', 'categories', 'brands', 'unitTypes'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.view'), 403);

        $company = $this->tenant->company($user);
        $products = Product::where('company_id', $company->id)
            ->with(['category', 'brandModel', 'unitType'])
            ->orderBy('name')
            ->get();

        $headers = [
            'ID', 'Product Title', 'Barcode', 'SKU', 'Brand',
            'Category', 'Unit', 'Purchase Price', 'Selling Price',
            'Alert Quantity', 'Status', 'Created At'
        ];

        $rows = [];
        foreach ($products as $p) {
            $rows[] = [
                $p->id,
                $p->name,
                $p->barcode,
                $p->sku,
                $p->brandModel?->name ?: ($p->brand ?: ''),
                $p->category?->name ?: '',
                $p->unitType?->name ?: '',
                $p->cost_price,
                $p->sale_price,
                $p->alert_quantity,
                $p->is_active ? 'Active' : 'Inactive',
                $p->created_at?->format('Y-m-d H:i:s'),
            ];
        }

        return $this->csvService->export('products_' . date('Y_m_d_His') . '.csv', $headers, $rows);
    }

    public function exportPdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.view'), 403);

        $company = $this->tenant->company($user);
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $brandId = $request->query('brand_id');
        $status = $request->query('status');

        $query = Product::where('company_id', $company->id)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->with(['category', 'brandModel', 'unitType', 'branchStocks'])
            ->orderBy('name');

        $products = $query->get();

        $totals = [
            'total_items' => $products->count(),
            'total_stock' => (float) $products->sum(fn ($p) => $p->branchStocks->sum('quantity')),
            'total_cost_value' => (float) $products->sum(fn ($p) => $p->cost_price * $p->branchStocks->sum('quantity')),
            'total_sale_value' => (float) $products->sum(fn ($p) => $p->sale_price * $p->branchStocks->sum('quantity')),
        ];

        $filters = $request->only(['category_id', 'brand_id', 'status', 'q']);

        $options = new \Dompdf\Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new \Dompdf\Dompdf($options);
        $html = view('admin.products.export-pdf', compact(
            'products',
            'totals',
            'company',
            'user',
            'filters'
        ))->render();

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'products_combined_report_' . date('Y_m_d_His') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function sampleCsv(): StreamedResponse
    {
        $headers = [
            'name', 'barcode', 'sku', 'brand_name', 'category_name',
            'unit_name', 'cost_price', 'sale_price', 'alert_quantity',
            'is_active', 'description'
        ];

        $rows = [
            [
                'Yamaha R15 V4 Helmet', '8901234567890', 'HELM-001', 'Yamaha', 'Helmets',
                'Piece', '2500.00', '3200.00', '5', '1', 'High quality premium helmet'
            ],
            [
                'Honda Genuine Engine Oil', '8901234567891', 'OIL-002', 'Honda', 'Lubricants',
                'Liter', '650.00', '800.00', '10', '1', 'Synthetic 4T engine oil'
            ],
        ];

        return $this->csvService->export('products_sample_template.csv', $headers, $rows);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('products.create'), 403);

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $company = $this->tenant->company($user);
        $records = $this->csvService->parse($request->file('csv_file'));

        if (empty($records)) {
            return redirect()->back()->with('error', __('messages.csv_no_valid_rows'));
        }

        $created = 0;
        $skipped = 0;

        foreach ($records as $row) {
            $name = trim($row['name'] ?? $row['product_name'] ?? $row['title'] ?? '');
            if ($name === '') {
                $skipped++;
                continue;
            }

            // Resolve Brand
            $brandId = null;
            $brandName = trim($row['brand_name'] ?? $row['brand'] ?? '');
            if ($brandName !== '') {
                $brand = Brand::firstOrCreate([
                    'company_id' => $company->id,
                    'name' => $brandName,
                ], [
                    'is_active' => true,
                ]);
                $brandId = $brand->id;
            }

            // Resolve Category
            $categoryId = null;
            $catName = trim($row['category_name'] ?? $row['category'] ?? '');
            if ($catName !== '') {
                $category = ProductCategory::firstOrCreate([
                    'company_id' => $company->id,
                    'name' => $catName,
                ], [
                    'is_active' => true,
                ]);
                $categoryId = $category->id;
            }

            // Resolve Unit
            $unitId = null;
            $unitName = trim($row['unit_name'] ?? $row['unit'] ?? '');
            if ($unitName !== '') {
                $unit = UnitType::firstOrCreate([
                    'company_id' => $company->id,
                    'name' => $unitName,
                ], [
                    'is_active' => true,
                ]);
                $unitId = $unit->id;
            }

            // Prices
            $costPrice = floatval(trim($row['cost_price'] ?? $row['purchase_price'] ?? '0'));
            $salePrice = floatval(trim($row['sale_price'] ?? $row['selling_price'] ?? '0'));
            $alertQty = floatval(trim($row['alert_quantity'] ?? $row['alert_qty'] ?? '0'));

            // Barcode & SKU uniqueness check within company
            $barcode = trim($row['barcode'] ?? '');
            if ($barcode !== '') {
                if (Product::where('company_id', $company->id)->where('barcode', $barcode)->exists()) {
                    $barcode = (string) rand(100000000000, 999999999999);
                }
            } else {
                $barcode = (string) rand(100000000000, 999999999999);
            }

            $sku = trim($row['sku'] ?? '');
            if ($sku !== '') {
                if (Product::where('company_id', $company->id)->where('sku', $sku)->exists()) {
                    $sku = 'SKU-' . strtoupper(Str::random(6));
                }
            } else {
                $sku = 'SKU-' . strtoupper(Str::random(6));
            }

            $isActive = !isset($row['is_active']) || in_array(strtolower(trim((string)$row['is_active'])), ['1', 'true', 'active', 'yes'], true);
            $description = trim($row['description'] ?? '');

            Product::create([
                'company_id' => $company->id,
                'name' => $name,
                'brand' => $brandName ?: null,
                'brand_id' => $brandId,
                'category_id' => $categoryId,
                'unit_id' => $unitId,
                'cost_price' => $costPrice,
                'sale_price' => $salePrice,
                'alert_quantity' => $alertQty,
                'sku' => $sku,
                'barcode' => $barcode,
                'is_active' => $isActive,
                'description' => $description ?: null,
                'product_type' => 'simple',
            ]);

            $created++;
        }

        return redirect()->route('products.index')->with('success', __('messages.csv_import_success', [
            'created' => $created,
            'skipped' => $skipped,
        ]));
    }
}
