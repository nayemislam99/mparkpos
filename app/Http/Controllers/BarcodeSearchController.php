<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Pos\TenantContext;
use App\Services\Product\ProductSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarcodeSearchController extends Controller
{
    public function __construct(
        private TenantContext $tenant,
        private ProductSearchService $searchService,
    ) {}

    public function search(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $company = $this->tenant->company($user, $request->query('company_id'));

        $queryTerm = trim((string) $request->query('q', ''));
        $branchId = $user->isBranchUser() && $user->branch_id
            ? $user->branch_id
            : $request->query('branch_id');

        $results = $this->searchService->search($company, [
            'q' => $queryTerm,
            'branch_id' => $branchId,
            'use_last_price' => $request->boolean('use_last_price'),
            'exact' => $request->boolean('exact'),
            'only_in_stock' => $request->boolean('only_in_stock'),
            'limit' => max(1, min((int) $request->query('limit', 25), 60)),
            'all' => $request->has('all'),
        ]);

        return response()->json([
            'success' => true,
            'count' => $results->count(),
            'data' => $results->values(),
        ]);
    }
}
