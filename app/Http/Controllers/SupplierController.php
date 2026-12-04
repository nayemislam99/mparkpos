<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\Csv\CsvService;
use App\Services\Pos\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
        private CsvService $csvService,
    ) {}

    /**
     * Display list of suppliers (Product Suppliers).
     */
    public function index(Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $status = $request->query('status'); // 'active', 'deactive', null (all)
        $search = trim((string) $request->query('q', ''));
        $supplierType = $request->query('supplier_type');

        $query = Supplier::query()
            ->where('company_id', $company->id)
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $currentUser->branch_id)->orWhereNull('branch_id')))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'deactive', fn ($q) => $q->where('is_active', false))
            ->when($supplierType, fn ($q) => $q->where('supplier_type', $supplierType))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with(['branch'])
            ->orderBy('name');

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $suppliers = $query->paginate($perPage)->withQueryString();

        $allSuppliers = Supplier::where('company_id', $company->id)
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $currentUser->branch_id)->orWhereNull('branch_id')))
            ->get();
        $stats = [
            'total' => $allSuppliers->count(),
            'active' => $allSuppliers->where('is_active', true)->count(),
            'inactive' => $allSuppliers->where('is_active', false)->count(),
            'total_advance' => $allSuppliers->sum('advance_balance'),
            'total_due' => $allSuppliers->sum(fn ($s) => max(0, $s->calculated_balance)),
        ];

        $branches = $this->tenant->accessibleBranches($company, $currentUser);
        $supplierTypes = [
            'wholesaler' => 'Wholesaler',
            'distributor' => 'Distributor',
            'manufacturer' => 'Manufacturer',
            'importer' => 'Importer',
            'trader' => 'Trader',
        ];

        return view('admin.suppliers.index', compact(
            'suppliers',
            'stats',
            'status',
            'search',
            'supplierType',
            'branches',
            'supplierTypes',
            'perPage'
        ));
    }

    /**
     * Show form for creating a new supplier.
     */
    public function create(Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.create'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $branches = $this->tenant->accessibleBranches($company, $currentUser);
        $nextCode = Supplier::generateCode($company->id);

        $supplierTypes = [
            'wholesaler' => 'Wholesaler',
            'distributor' => 'Distributor',
            'manufacturer' => 'Manufacturer',
            'importer' => 'Importer',
            'trader' => 'Trader',
        ];

        return view('admin.suppliers.create', compact('branches', 'nextCode', 'supplierTypes'));
    }

    /**
     * Store a newly created supplier.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.create'), 403);

        $company = $this->tenant->company($currentUser, $request->input('company_id'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('suppliers', 'code')->where('company_id', $company->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'branch_id' => [
                'nullable',
                Rule::exists('branches', 'id')->where('company_id', $company->id),
            ],
            'supplier_type' => ['required', 'string', 'max:50'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', 'string', Rule::in(['due', 'advance'])],
            'due_limit' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable'],
            'notes' => ['nullable', 'string'],
        ]);

        $openingBalance = (float) ($validated['opening_balance'] ?? 0.00);
        $openingType = $validated['opening_balance_type'];
        $advanceBalance = $openingType === 'advance' ? $openingBalance : 0.00;

        if ($currentUser->isBranchUser() && $currentUser->branch_id) {
            $validated['branch_id'] = $currentUser->branch_id;
        }

        $supplier = Supplier::create([
            'company_id' => $company->id,
            'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? null,
            'code' => strtoupper(trim($validated['code'])),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'supplier_type' => $validated['supplier_type'],
            'opening_balance' => $openingBalance,
            'opening_balance_type' => $openingType,
            'advance_balance' => $advanceBalance,
            'due_limit' => (float) ($validated['due_limit'] ?? 0.00),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $currentUser->id,
            'updated_by' => $currentUser->id,
        ]);

        return redirect()->route('suppliers.index')->with('success', __('messages.supplier_created_success'));
    }

    /**
     * Show detailed profile and transaction ledger for a specific supplier.
     */
    public function show(Supplier $supplier, Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $supplier->loadMissing(['branch', 'company']);

        $purchases = $supplier->purchases()->latest('purchase_date')->take(20)->get();
        $payments = $supplier->payments()->latest('paid_at')->take(20)->get();
        $returns = $supplier->returns()->latest('return_date')->take(20)->get();

        // Build combined ledger timeline
        $timeline = collect();

        if ((float) $supplier->opening_balance > 0) {
            $timeline->push([
                'date' => $supplier->created_at->format('Y-m-d'),
                'type' => 'Opening Balance (' . ucfirst($supplier->opening_balance_type) . ')',
                'reference' => 'OPENING',
                'debit' => $supplier->opening_balance_type === 'due' ? (float) $supplier->opening_balance : 0.00,
                'credit' => $supplier->opening_balance_type === 'advance' ? (float) $supplier->opening_balance : 0.00,
                'note' => 'Initial opening balance',
            ]);
        }

        foreach ($purchases as $p) {
            $timeline->push([
                'date' => $p->purchase_date->format('Y-m-d'),
                'type' => 'Purchase Invoice',
                'reference' => $p->invoice_no,
                'debit' => (float) $p->total_amount,
                'credit' => (float) $p->paid_amount,
                'note' => $p->note,
            ]);
        }

        foreach ($payments as $pay) {
            $timeline->push([
                'date' => $pay->paid_at->format('Y-m-d'),
                'type' => $pay->type === 'advance_payment' ? 'Advance Payment' : 'Due Payment',
                'reference' => $pay->reference_no ?? 'PAY-' . $pay->id,
                'debit' => 0.00,
                'credit' => (float) $pay->amount,
                'note' => $pay->note,
            ]);
        }

        foreach ($returns as $ret) {
            $timeline->push([
                'date' => $ret->return_date->format('Y-m-d'),
                'type' => 'Purchase Return',
                'reference' => $ret->return_invoice,
                'debit' => 0.00,
                'credit' => (float) $ret->total_amount,
                'note' => $ret->note,
            ]);
        }

        $timeline = $timeline->sortByDesc('date')->values();

        return view('admin.suppliers.show', compact('supplier', 'purchases', 'payments', 'returns', 'timeline'));
    }

    /**
     * Show edit form for supplier.
     */
    public function edit(Supplier $supplier, Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.update'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $company = $this->tenant->company($currentUser, $supplier->company_id);
        $branches = $this->tenant->accessibleBranches($company, $currentUser);

        $supplierTypes = [
            'wholesaler' => 'Wholesaler',
            'distributor' => 'Distributor',
            'manufacturer' => 'Manufacturer',
            'importer' => 'Importer',
            'trader' => 'Trader',
        ];

        return view('admin.suppliers.edit', compact('supplier', 'branches', 'supplierTypes'));
    }

    /**
     * Update supplier details.
     */
    public function update(Supplier $supplier, Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.update'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('suppliers', 'code')->ignore($supplier->id)->where('company_id', $supplier->company_id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'branch_id' => [
                'nullable',
                Rule::exists('branches', 'id')->where('company_id', $supplier->company_id),
            ],
            'supplier_type' => ['required', 'string', 'max:50'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', 'string', Rule::in(['due', 'advance'])],
            'due_limit' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($currentUser->isBranchUser() && $currentUser->branch_id) {
            $validated['branch_id'] = $currentUser->branch_id;
        }

        $openingBalance = (float) ($validated['opening_balance'] ?? 0.00);
        $openingType = $validated['opening_balance_type'];

        $supplier->update([
            'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? null,
            'code' => strtoupper(trim($validated['code'])),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'supplier_type' => $validated['supplier_type'],
            'opening_balance' => $openingBalance,
            'opening_balance_type' => $openingType,
            'due_limit' => (float) ($validated['due_limit'] ?? 0.00),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $currentUser->id,
        ]);

        return redirect()->route('suppliers.index')->with('success', __('messages.supplier_updated_success'));
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Supplier $supplier, Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.update'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $supplier->update(['is_active' => ! $supplier->is_active]);

        return redirect()->back()->with('success', __('messages.supplier_status_updated'));
    }

    /**
     * Soft delete supplier.
     */
    public function destroy(Supplier $supplier, Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.delete'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', __('messages.supplier_deleted_success'));
    }

    /**
     * Pay due to supplier.
     */
    public function payDue(Supplier $supplier, Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.pay'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', Rule::in(['cash', 'bank', 'mobile_banking', 'cheque'])],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $amount = (float) $validated['amount'];

        SupplierPayment::create([
            'company_id' => $supplier->company_id,
            'branch_id' => $supplier->branch_id,
            'supplier_id' => $supplier->id,
            'paid_by' => $currentUser->id,
            'type' => 'due_payment',
            'amount' => $amount,
            'method' => $validated['method'],
            'reference_no' => $validated['reference_no'] ?? null,
            'note' => $validated['note'] ?? null,
            'paid_at' => ! empty($validated['paid_at']) ? Carbon::parse($validated['paid_at']) : now(),
        ]);

        return redirect()->back()->with('success', __('messages.due_payment_success', ['amount' => number_format($amount, 2)]));
    }

    /**
     * Pay advance to supplier.
     */
    public function payAdvance(Supplier $supplier, Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.pay'), 403);
        abort_unless($currentUser->canAccessCompany($supplier->company_id), 403);
        abort_if($currentUser->isBranchUser() && $currentUser->branch_id && $supplier->branch_id !== null && (int) $supplier->branch_id !== (int) $currentUser->branch_id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', Rule::in(['cash', 'bank', 'mobile_banking', 'cheque'])],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $amount = (float) $validated['amount'];

        SupplierPayment::create([
            'company_id' => $supplier->company_id,
            'branch_id' => $supplier->branch_id ?: ($currentUser->isBranchUser() ? $currentUser->branch_id : null),
            'supplier_id' => $supplier->id,
            'paid_by' => $currentUser->id,
            'type' => 'advance_payment',
            'amount' => $amount,
            'method' => $validated['method'],
            'reference_no' => $validated['reference_no'] ?? null,
            'note' => $validated['note'] ?? null,
            'paid_at' => ! empty($validated['paid_at']) ? Carbon::parse($validated['paid_at']) : now(),
        ]);

        $supplier->increment('advance_balance', $amount);

        return redirect()->back()->with('success', __('messages.advance_payment_success', ['amount' => number_format($amount, 2)]));
    }

    /**
     * Purchase Due Payment page (matching sidebar Image 3).
     */
    public function duePaymentsList(Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $search = trim((string) $request->query('q', ''));

        $suppliers = Supplier::where('company_id', $company->id)
            ->where('is_active', true)
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $currentUser->branch_id)->orWhereNull('branch_id')))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->get()
            ->filter(fn ($s) => $s->calculated_balance > 0)
            ->values();

        $recentPayments = SupplierPayment::where('company_id', $company->id)
            ->where('type', 'due_payment')
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where('branch_id', $currentUser->branch_id))
            ->with(['supplier', 'payer'])
            ->latest('paid_at')
            ->take(15)
            ->get();

        return view('admin.suppliers.due-payments', compact('suppliers', 'recentPayments', 'search'));
    }

    /**
     * Supplier Advance page (matching sidebar Image 3).
     */
    public function advancePaymentsList(Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $search = trim((string) $request->query('q', ''));

        $suppliers = Supplier::where('company_id', $company->id)
            ->where('is_active', true)
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $currentUser->branch_id)->orWhereNull('branch_id')))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $advancePayments = SupplierPayment::where('company_id', $company->id)
            ->where('type', 'advance_payment')
            ->when($currentUser->isBranchUser() && $currentUser->branch_id, fn ($q) => $q->where('branch_id', $currentUser->branch_id))
            ->with(['supplier', 'payer'])
            ->latest('paid_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.suppliers.advance-payments', compact('suppliers', 'advancePayments', 'search'));
    }

    /**
     * Suppliers Ledger Table (matching Image 4).
     */
    public function ledgerTable(Request $request): View
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $branchId = $currentUser->isBranchUser() && $currentUser->branch_id
            ? $currentUser->branch_id
            : $request->query('branch_id');
        $supplierType = $request->query('supplier_type');
        $search = trim((string) $request->query('q', ''));
        $dateType = $request->query('date_type', 'all');

        $query = Supplier::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($supplierType, fn ($q) => $q->where('supplier_type', $supplierType))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with(['branch'])
            ->orderBy('name');

        $suppliers = $query->get();

        $totals = [
            'invoice_total' => $suppliers->sum(fn ($s) => $s->invoice_total),
            'instant_paid' => $suppliers->sum(fn ($s) => $s->instant_paid),
            'others_paid' => $suppliers->sum(fn ($s) => $s->others_paid),
            'return_products' => $suppliers->sum(fn ($s) => $s->return_products),
            'calculated_balance' => $suppliers->sum(fn ($s) => $s->calculated_balance),
            'db_balance' => $suppliers->sum(fn ($s) => $s->db_balance),
        ];

        $branches = $this->tenant->accessibleBranches($company, $currentUser);
        $supplierTypes = [
            'wholesaler' => 'Wholesaler',
            'distributor' => 'Distributor',
            'manufacturer' => 'Manufacturer',
            'importer' => 'Importer',
            'trader' => 'Trader',
        ];

        return view('admin.suppliers.ledger-table', compact(
            'suppliers',
            'totals',
            'branches',
            'branchId',
            'supplierTypes',
            'supplierType',
            'search',
            'dateType'
        ));
    }

    /**
     * Download existing suppliers as CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));

        $suppliers = Supplier::where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        $headers = [
            'SL',
            'Company Name',
            'Supplier Name',
            'Code',
            'Phone',
            'Email',
            'Address',
            'City',
            'Supplier Type',
            'Opening Balance',
            'Opening Balance Type',
            'Advance Balance',
            'Calculated Balance',
            'Status',
        ];

        $rows = [];
        foreach ($suppliers as $i => $s) {
            $rows[] = [
                $i + 1,
                $s->company_name ?? '',
                $s->name,
                $s->code,
                $s->phone ?? '',
                $s->email ?? '',
                $s->address ?? '',
                $s->city ?? '',
                $s->supplier_type,
                $s->opening_balance,
                $s->opening_balance_type,
                $s->advance_balance,
                $s->calculated_balance,
                $s->is_active ? 'Active' : 'Inactive',
            ];
        }

        return $this->csvService->export('suppliers_export_' . now()->format('Ymd_His') . '.csv', $headers, $rows);
    }

    /**
     * Download filtered suppliers as a combined PDF report.
     */
    public function exportPdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.view'), 403);

        $company = $this->tenant->company($currentUser, $request->query('company_id'));
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $supplierType = $request->query('supplier_type');
        $branchId = $currentUser->isBranchUser() && $currentUser->branch_id
            ? $currentUser->branch_id
            : $request->query('branch_id');

        $query = Supplier::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'deactive', fn ($q) => $q->where('is_active', false))
            ->when($supplierType, fn ($q) => $q->where('supplier_type', $supplierType))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with(['branch'])
            ->orderBy('name');

        $suppliers = $query->get();

        $totals = [
            'invoice_total' => (float) $suppliers->sum(fn ($s) => $s->invoice_total),
            'instant_paid' => (float) $suppliers->sum(fn ($s) => $s->instant_paid),
            'others_paid' => (float) $suppliers->sum(fn ($s) => $s->others_paid),
            'return_products' => (float) $suppliers->sum(fn ($s) => $s->return_products),
            'calculated_balance' => (float) $suppliers->sum(fn ($s) => $s->calculated_balance),
        ];

        $filterBranchName = $branchId ? Branch::find($branchId)?->name : null;
        $filters = $request->only(['status', 'supplier_type', 'branch_id', 'q']);

        $options = new \Dompdf\Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new \Dompdf\Dompdf($options);
        $html = view('admin.suppliers.export-pdf', compact(
            'suppliers',
            'totals',
            'company',
            'currentUser',
            'filters',
            'filterBranchName'
        ))->render();

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'suppliers_combined_report_' . date('Y_m_d_His') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Download demo sample CSV for suppliers.
     */
    public function sampleCsv(): StreamedResponse
    {
        $headers = [
            'Company Name',
            'Supplier Name',
            'Code',
            'Phone',
            'Email',
            'Address',
            'City',
            'Supplier Type',
            'Opening Balance',
            'Opening Balance Type',
        ];

        $rows = [
            [
                'Nova Company',
                'Ahmed Sohag',
                'SUP-00001',
                '01763254568',
                'sohag@example.com',
                'Jamtola, Dhaka',
                'Dhaka',
                'wholesaler',
                '50000.00',
                'due',
            ],
            [
                'Global Traders',
                'Rafiqul Islam',
                'SUP-00002',
                '01876543210',
                'rafiq@example.com',
                'Agrabad, Chittagong',
                'Chittagong',
                'distributor',
                '20000.00',
                'advance',
            ],
        ];

        return $this->csvService->export('sample_suppliers.csv', $headers, $rows);
    }

    /**
     * Bulk Upload suppliers from CSV.
     */
    public function importCsv(Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_unless($currentUser->can('suppliers.create'), 403);

        $company = $this->tenant->company($currentUser, $request->input('company_id'));

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $rows = $this->csvService->parse($request->file('csv_file'));
        if (empty($rows)) {
            return redirect()->back()->with('error', __('messages.csv_empty_or_invalid'));
        }

        $imported = 0;
        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $name = trim($row['supplier_name'] ?? $row['supplier name'] ?? $row['name'] ?? $row['Supplier Name'] ?? $row['Name'] ?? '');
                if ($name === '') {
                    continue;
                }

                $code = trim($row['code'] ?? $row['supplier_code'] ?? $row['supplier code'] ?? $row['Code'] ?? '');
                if ($code === '') {
                    $code = Supplier::generateCode($company->id);
                }

                // Skip existing code
                if (Supplier::where('company_id', $company->id)->where('code', $code)->exists()) {
                    continue;
                }

                $companyName = trim($row['company_name'] ?? $row['company name'] ?? $row['Company Name'] ?? '');
                $phone = trim($row['phone'] ?? $row['Phone'] ?? '');
                $email = trim($row['email'] ?? $row['Email'] ?? '');
                $address = trim($row['address'] ?? $row['Address'] ?? '');
                $city = trim($row['city'] ?? $row['City'] ?? '');
                $type = strtolower(trim($row['supplier_type'] ?? $row['supplier type'] ?? $row['Supplier Type'] ?? 'wholesaler'));
                $openingBal = (float) ($row['opening_balance'] ?? $row['opening balance'] ?? $row['Opening Balance'] ?? 0.00);
                $openingType = strtolower(trim($row['opening_balance_type'] ?? $row['opening balance type'] ?? $row['Opening Balance Type'] ?? 'due'));
                if (! in_array($openingType, ['due', 'advance'], true)) {
                    $openingType = 'due';
                }

                $advanceBalance = $openingType === 'advance' ? $openingBal : 0.00;

                Supplier::create([
                    'company_id' => $company->id,
                    'name' => $name,
                    'company_name' => $companyName !== '' ? $companyName : null,
                    'code' => strtoupper($code),
                    'phone' => $phone !== '' ? $phone : null,
                    'email' => $email !== '' ? $email : null,
                    'address' => $address !== '' ? $address : null,
                    'city' => $city !== '' ? $city : null,
                    'supplier_type' => $type !== '' ? $type : 'wholesaler',
                    'opening_balance' => $openingBal,
                    'opening_balance_type' => $openingType,
                    'advance_balance' => $advanceBalance,
                    'is_active' => true,
                    'created_by' => $currentUser->id,
                    'updated_by' => $currentUser->id,
                ]);

                $imported++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'CSV Import failed: ' . $e->getMessage());
        }

        return redirect()->route('suppliers.index')->with('success', __('messages.csv_imported_success', ['count' => $imported]));
    }
}
