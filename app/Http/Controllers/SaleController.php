<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    /**
     * Resolve tenant context.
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
     * 1. List of sales / invoices.
     */
    public function index(Request $request): View
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $customerId = $request->filled('customer_id') ? (int) $request->customer_id : null;
        $paymentStatus = $request->input('payment_status', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = trim((string) $request->input('q', ''));

        $query = Sale::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->when($paymentStatus !== 'all', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($startDate, fn ($q) => $q->whereDate('sold_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('sold_at', '<=', $endDate))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search): void {
                            $cq->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->with(['branch', 'customer', 'creator', 'items', 'payments'])
            ->latest('sold_at')
            ->latest('id');

        // Stats summary
        $statsQuery = Sale::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($startDate, fn ($q) => $q->whereDate('sold_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('sold_at', '<=', $endDate));

        $totalSalesCount = (clone $statsQuery)->count();
        $totalSalesAmount = (float) (clone $statsQuery)->sum('grand_total');
        $totalPaidAmount = (float) (clone $statsQuery)->sum('paid_total');
        $totalDueAmount = (float) (clone $statsQuery)->sum('due_total');

        $sales = $query->paginate(20)->withQueryString();

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);

        return view('admin.sales.index', compact(
            'sales',
            'branches',
            'customers',
            'branchId',
            'customerId',
            'paymentStatus',
            'startDate',
            'endDate',
            'search',
            'totalSalesCount',
            'totalSalesAmount',
            'totalPaidAmount',
            'totalDueAmount',
            'isBranchUser'
        ));
    }

    /**
     * 2. View sale / invoice details.
     */
    public function show(Sale $sale): View
    {
        [$user, $company] = $this->getTenantContext();
        abort_unless((int) $sale->company_id === (int) $company->id, 403);

        $sale->load(['branch', 'customer', 'creator', 'items.product', 'payments.receiver']);

        return view('admin.sales.show', compact('sale'));
    }

    /**
     * 3. Print invoice / thermal receipt.
     */
    public function printInvoice(Request $request, Sale $sale): View
    {
        [$user, $company] = $this->getTenantContext();
        abort_unless((int) $sale->company_id === (int) $company->id, 403);

        $sale->load(['branch', 'customer', 'creator', 'items', 'payments']);
        $paper = $request->input('paper', '80mm'); // 58mm, 80mm, a4
        $autoPrint = $request->boolean('auto', true);

        return view('admin.sales.print', compact('sale', 'paper', 'autoPrint'));
    }

    /**
     * 4. Export sales list as PDF report.
     */
    public function exportPdf(Request $request): Response
    {
        [$user, $company, $isBranchUser, $userBranchId] = $this->getTenantContext();

        $branchId = $isBranchUser ? $userBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $customerId = $request->filled('customer_id') ? (int) $request->customer_id : null;
        $paymentStatus = $request->input('payment_status', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = trim((string) $request->input('q', ''));

        $query = Sale::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->when($paymentStatus !== 'all', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($startDate, fn ($q) => $q->whereDate('sold_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('sold_at', '<=', $endDate))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->with(['branch', 'customer', 'creator', 'items'])
            ->latest('sold_at')
            ->latest('id');

        $sales = $query->get();

        $totals = [
            'grand_total' => (float) $sales->sum('grand_total'),
            'paid_total' => (float) $sales->sum('paid_total'),
            'due_total' => (float) $sales->sum('due_total'),
        ];

        $filterBranchName = $branchId ? Branch::find($branchId)?->name : null;
        $filterCustomerName = $customerId ? Customer::find($customerId)?->name : null;
        $filters = $request->only(['branch_id', 'customer_id', 'payment_status', 'start_date', 'end_date', 'q']);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new Dompdf($options);
        $html = view('admin.sales.export-pdf', compact(
            'sales',
            'totals',
            'company',
            'user',
            'filters',
            'filterBranchName',
            'filterCustomerName'
        ))->render();

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'sales_report_' . date('Y_m_d_His') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * 5. Collect payment for remaining invoice due.
     */
    public function collectPayment(Request $request, Sale $sale): RedirectResponse
    {
        [$user, $company] = $this->getTenantContext();
        abort_unless((int) $sale->company_id === (int) $company->id, 403);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . (float) $sale->due_total,
            'method' => 'required|string|in:cash,card,mobile_banking,bank_transfer',
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($sale, $company, $user, $validated, $amount): void {
            SalePayment::create([
                'company_id' => $company->id,
                'sale_id' => $sale->id,
                'received_by' => $user->id,
                'method' => $validated['method'],
                'amount' => $amount,
                'reference' => $validated['reference'] ?? null,
                'note' => $validated['note'] ?? null,
                'paid_at' => now(),
            ]);

            $newPaid = round((float) $sale->paid_total + $amount, 2);
            $newDue = max(0, round((float) $sale->grand_total - $newPaid, 2));
            $paymentStatus = $newDue <= 0.001 ? 'paid' : 'partial';

            $sale->update([
                'paid_total' => $newPaid,
                'due_total' => $newDue,
                'payment_status' => $paymentStatus,
            ]);

            // If customer exists and customer_payments table exists, log customer payment
            if ($sale->customer_id && \Illuminate\Support\Facades\Schema::hasTable('customer_payments')) {
                DB::table('customer_payments')->insert([
                    'company_id' => $company->id,
                    'branch_id' => $sale->branch_id,
                    'customer_id' => $sale->customer_id,
                    'received_by' => $user->id,
                    'amount' => $amount,
                    'method' => $validated['method'],
                    'reference_no' => $validated['reference'] ?? null,
                    'note' => 'Invoice ' . $sale->invoice_number . ' due payment: ' . ($validated['note'] ?? ''),
                    'paid_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', "Payment of {$amount} recorded successfully on invoice {$sale->invoice_number}.");
    }
}
