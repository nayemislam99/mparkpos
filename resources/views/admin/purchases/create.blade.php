@extends('admin.layouts.dashboard')

@section('title', 'Stock In / Purchase | ' . config('app.name', 'Micro POS'))

@push('css')
<style>
    .pos-stock-in-container {
        font-family: inherit;
    }
    .pos-cart-table th {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        color: #475569;
        background-color: #f8fafc !important;
        border-bottom: 2px solid #e2e8f0 !important;
        padding: 10px 14px;
        white-space: nowrap;
    }
    .pos-cart-table td {
        padding: 10px 14px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .pos-cart-qty-input, .pos-cart-price-input {
        width: 100px;
        font-weight: 600;
        text-align: right;
    }
    .pos-stat-box {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        padding: 12px 20px;
        flex: 1;
        min-width: 140px;
    }
    .pos-stat-box .stat-label {
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .pos-stat-box .stat-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
    }
    .pos-branch-pills-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        max-height: 160px;
        overflow-y: auto;
        padding: 4px 0;
    }
    .branch-search-input {
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        padding: 8px 12px;
        font-size: 0.88rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-3 pos-stock-in-container">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="h4 fw-bold mb-0 text-dark">Stock In / Purchase</h3>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">Universal Engine</span>
            </div>
            <p class="text-muted small mb-0 mt-1">Multi-location inventory receiver with barcode scanner and supplier ledger sync</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i> Purchase List
            </a>
        </div>
    </div>

    <form id="purchaseForm" action="{{ route('purchases.store') }}" method="POST">
        @csrf
        <input type="hidden" name="purchase_type" id="purchaseTypeInput" value="{{ old('purchase_type', 'general') }}">
        <input type="hidden" name="branch_id" id="selectedBranchId" value="{{ old('branch_id', $defaultBranchId) }}">

        {{-- Top Section: Type Selection Pills --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-secondary small text-uppercase me-2">Type:</span>
                        <button type="button" class="pos-type-pill {{ old('purchase_type', 'general') === 'general' ? 'active' : '' }}" data-type="general">
                            <i class="bi {{ old('purchase_type', 'general') === 'general' ? 'bi-record-circle-fill' : 'bi-circle' }}"></i>
                            <span>General Purchase</span>
                            <span class="badge bg-light text-dark ms-1" style="font-size:10px;">Supplier Due/Advance</span>
                        </button>
                        <button type="button" class="pos-type-pill {{ old('purchase_type') === 'ownstock' ? 'active' : '' }}" data-type="ownstock">
                            <i class="bi {{ old('purchase_type') === 'ownstock' ? 'bi-record-circle-fill' : 'bi-circle' }}"></i>
                            <span>Own Stock</span>
                            <span class="badge bg-light text-dark ms-1" style="font-size:10px;">In-house</span>
                        </button>
                        <button type="button" class="pos-type-pill {{ old('purchase_type') === 'opening' ? 'active' : '' }}" data-type="opening">
                            <i class="bi {{ old('purchase_type') === 'opening' ? 'bi-record-circle-fill' : 'bi-circle' }}"></i>
                            <span>Opening Stock</span>
                            <span class="badge bg-light text-dark ms-1" style="font-size:10px;">Initial</span>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label small fw-semibold text-muted mb-0">Date:</label>
                            <input type="date" name="purchase_date" class="form-control form-control-sm" value="{{ old('purchase_date', date('Y-m-d')) }}" required style="width: 145px;">
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label small fw-semibold text-muted mb-0">Invoice #:</label>
                            <input type="text" name="invoice_no" class="form-control form-control-sm font-monospace fw-bold" value="{{ old('invoice_no', $nextInvoiceNo) }}" required style="width: 170px;">
                        </div>
                    </div>
                </div>

                {{-- Supplier Section (Visible only when General Purchase) --}}
                <div id="supplierSection" class="mt-3 pt-3 border-top {{ old('purchase_type', 'general') === 'general' ? '' : 'd-none' }}">
                    <div class="row align-items-center g-3">
                        <div class="col-12 col-md-5">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-bold small text-dark mb-0">
                                    Supplier <span class="text-danger">*</span>
                                </label>
                                <a href="{{ route('suppliers.create') }}" target="_blank" class="text-primary text-decoration-none small" style="font-size: 11px;">
                                    <i class="bi bi-plus-circle me-1"></i> Add Supplier
                                </a>
                            </div>
                            <select name="supplier_id" id="supplierSelect" class="form-select form-select-sm select2">
                                <option value="">-- Choose Supplier --</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>
                                        {{ $s->name }} {{ $s->company_name ? "({$s->company_name})" : '' }} - {{ $s->phone ?? $s->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-7">
                            <div id="supplierBalanceCard" class="p-2 px-3 rounded border bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="small">
                                    <span class="text-muted">Previous Balance:</span>
                                    <strong id="supplierBalanceDisplay" class="ms-1 fs-6 text-secondary">Select a supplier</strong>
                                </div>
                                <div id="supplierInfoDetails" class="small text-muted font-monospace" style="font-size: 11px;">
                                    No supplier selected
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Workspace: Left (Find Products) | Right (Cart Table & Summary) --}}
        <div class="row g-3">
            {{-- Left Column: Find Products (Matches Image Left Panel) --}}
            <div class="col-12 col-lg-4 col-xl-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-3">Find products</h6>

                        {{-- Search Input Wrapper --}}
                        <div class="pos-search-input-wrapper mb-2">
                            <input type="text"
                                   id="universalProductSearchInput"
                                   class="form-control pos-search-input"
                                   placeholder="Name, SKU or barcode"
                                   autocomplete="off"
                                   autofocus>
                            {{-- Dropdown Container --}}
                            <div id="universalProductSearchResults" class="pos-universal-search-dropdown shadow-lg rounded border bg-white" style="display:none; position:absolute; z-index:1050; max-height:360px; overflow-y:auto; width:100%; left:0; top:calc(100% + 4px);"></div>
                        </div>

                        {{-- Use Last Price Checkbox --}}
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="useLastPriceCheckbox" name="use_last_price" value="1">
                            <label class="form-check-label small fw-semibold text-secondary" for="useLastPriceCheckbox">
                                Use last stock-in price
                            </label>
                        </div>

                        {{-- Helper Subtext --}}
                        <div class="p-2 rounded bg-light border border-light-subtle text-muted small" style="font-size:12px;">
                            <i class="bi bi-info-circle me-1 text-primary"></i>
                            Type a product name or scan a barcode with your scanner for instant stock-in.
                        </div>

                        {{-- Selected Location Display on Left --}}
                        <div class="mt-4 pt-3 border-top">
                            <label class="form-label text-muted fw-semibold small text-uppercase" style="font-size:11px;">Target Godown / Branch</label>
                            <div id="leftBranchDisplay" class="d-flex align-items-center gap-2 p-2 rounded bg-light border">
                                <i class="bi bi-geo-alt-fill text-danger fs-5"></i>
                                <div>
                                    <div class="fw-bold text-dark small" id="leftBranchName">Not chosen yet</div>
                                    <div class="text-muted" style="font-size:11px;">Stock will increment here</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Cart Table & Summary (Matches Image Right Area) --}}
            <div class="col-12 col-lg-8 col-xl-9">
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-0">
                        {{-- Cart Table Header & Body --}}
                        <div class="table-responsive" style="min-height: 220px;">
                            <table class="table pos-cart-table table-hover mb-0" id="cartTable">
                                <thead>
                                    <tr>
                                        <th style="width: 35%;">Product Info</th>
                                        <th style="width: 15%; text-align: center;">Current Stock</th>
                                        <th style="width: 15%; text-align: right;">Quantity</th>
                                        <th style="width: 15%; text-align: right;">P Price</th>
                                        <th style="width: 15%; text-align: right;">Total</th>
                                        <th style="width: 5%; text-align: center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody">
                                    {{-- Dynamically populated via JS --}}
                                </tbody>
                            </table>

                            {{-- Empty State (Matches screenshot "No products yet") --}}
                            <div id="cartEmptyState" class="pos-cart-empty">
                                <div class="text-muted mb-2">
                                    <i class="bi bi-inbox fs-1 text-secondary opacity-50"></i>
                                </div>
                                <h5>No products yet</h5>
                                <p>Search or scan on the left; each product you pick lands here.</p>
                            </div>
                        </div>

                        {{-- Summary Counters Strip (Matches Cart Item, Cart Quantity, Total Gross) --}}
                        <div class="p-3 bg-light border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-3 w-100">
                                <div class="pos-stat-box">
                                    <div class="stat-label">Cart Item</div>
                                    <div class="stat-value" id="summaryCartItems">0</div>
                                </div>
                                <div class="pos-stat-box">
                                    <div class="stat-label">Cart Quantity</div>
                                    <div class="stat-value" id="summaryCartQuantity">0.000</div>
                                </div>
                                <div class="pos-stat-box">
                                    <div class="stat-label">Total Gross</div>
                                    <div class="stat-value text-primary">৳ <span id="summaryTotalGross">0.00</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stock Update Place Section (Matches Screenshot Pills) --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-bold text-dark mb-0">Stock Update Place</label>
                            <span id="branchStatusBadge" class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                Not chosen yet
                            </span>
                        </div>

                        {{-- Filter input --}}
                        <div class="mb-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" id="branchFilterInput" class="form-control border-start-0 branch-search-input" placeholder="Find a godown or branch">
                            </div>
                        </div>

                        {{-- Branch / Godown Pills List --}}
                        @php
                            $colors = ['pill-blue', 'pill-purple', 'pill-orange', 'pill-teal', 'pill-pink', 'pill-cyan'];
                        @endphp
                        <div class="pos-branch-pills-wrap" id="branchPillsContainer">
                            @foreach($branches as $index => $branch)
                                @php
                                    $colorClass = $colors[$index % count($colors)];
                                    $isSelected = ((int) $branch->id === (int) $defaultBranchId);
                                @endphp
                                <div class="pos-branch-pill {{ $colorClass }} {{ $isSelected ? 'active' : '' }}"
                                     data-branch-id="{{ $branch->id }}"
                                     data-branch-name="{{ $branch->name }}">
                                    <i class="bi {{ $isSelected ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                                    <span>{{ $branch->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Financials & Payment Details Card --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3">
                        <div class="row g-3">
                            {{-- Extra charges: Discount, Tax, Shipping --}}
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Discount (৳)</label>
                                <input type="number" step="0.01" min="0" name="discount_amount" id="discountInput" class="form-control form-control-sm text-end" value="0.00">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Tax / VAT (৳)</label>
                                <input type="number" step="0.01" min="0" name="tax_amount" id="taxInput" class="form-control form-control-sm text-end" value="0.00">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Shipping / Labour Cost (৳)</label>
                                <input type="number" step="0.01" min="0" name="shipping_cost" id="shippingInput" class="form-control form-control-sm text-end" value="0.00">
                            </div>

                            {{-- Payment Row (General Purchase only) --}}
                            <div id="paymentInputsRow" class="col-12 {{ old('purchase_type', 'general') === 'general' ? '' : 'd-none' }}">
                                <div class="p-3 rounded bg-light border">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-bold text-dark mb-1">Instant Paid (৳)</label>
                                            <input type="number" step="0.01" min="0" name="paid_amount" id="paidAmountInput" class="form-control form-control-sm fw-bold text-end" value="0.00">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Payment Method</label>
                                            <select name="payment_method" class="form-select form-select-sm">
                                                <option value="cash" selected>Cash</option>
                                                <option value="bank">Bank Transfer</option>
                                                <option value="mobile_banking">Mobile Banking (bKash/Nagad)</option>
                                                <option value="cheque">Cheque</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Payment Account / Ref</label>
                                            <input type="text" name="payment_account" class="form-control form-control-sm" placeholder="e.g. Cash In Hand / TrxID">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-bold text-danger mb-1">Current Due (৳)</label>
                                            <div class="fs-6 fw-bold text-danger font-monospace" id="purchaseDueDisplay">৳ 0.00</div>
                                        </div>
                                    </div>
                                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center text-muted small" style="font-size:12px;">
                                        <span>Projected Supplier Balance: <strong id="projectedBalanceDisplay" class="text-dark">৳ 0.00</strong></span>
                                        <span id="dueLimitWarning" class="text-danger fw-bold d-none"><i class="bi bi-exclamation-triangle-fill"></i> Exceeds Due Limit</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Notes --}}
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-secondary">Note / Remarks</label>
                                <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Optional purchase notes or supplier remarks"></textarea>
                            </div>
                        </div>

                        {{-- Submit Button Strip --}}
                        <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-between">
                            <div class="text-muted small">
                                Total Items: <strong id="footerItemsCount" class="text-dark">0</strong> |
                                Net Total: <strong id="footerGrandTotal" class="fs-5 fw-bold text-primary ms-1">৳ 0.00</strong>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="reset" class="btn btn-outline-secondary px-3" onclick="resetCart()">Reset</button>
                                <button type="submit" id="savePurchaseBtn" class="btn btn-primary px-4 py-2 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i> Save Stock In
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('admin/custom/universal-product-search.js') }}"></script>
<script>
    // Cart & UI State
    let cartItems = [];
    let currentSupplier = null;

    document.addEventListener('DOMContentLoaded', function() {
        initBranchPills();
        initTypePills();
        initUniversalSearch();
        initSupplierChange();
        initFinancialCalculation();

        // Initial setup for default branch
        const defaultBranchId = document.getElementById('selectedBranchId').value;
        if (defaultBranchId) {
            const activePill = document.querySelector(`.pos-branch-pill[data-branch-id="${defaultBranchId}"]`);
            if (activePill) {
                selectBranchPill(activePill);
            }
        }
    });

    // 1. Branch selection pills logic
    function initBranchPills() {
        const container = document.getElementById('branchPillsContainer');
        const filterInput = document.getElementById('branchFilterInput');

        container.addEventListener('click', function(e) {
            const pill = e.target.closest('.pos-branch-pill');
            if (pill) {
                selectBranchPill(pill);
            }
        });

        // Filter pills on typing
        filterInput.addEventListener('input', function() {
            const term = this.value.trim().toLowerCase();
            const pills = container.querySelectorAll('.pos-branch-pill');
            pills.forEach(p => {
                const name = p.getAttribute('data-branch-name').toLowerCase();
                p.style.display = name.includes(term) ? 'inline-flex' : 'none';
            });
        });
    }

    function selectBranchPill(pill) {
        document.querySelectorAll('.pos-branch-pill').forEach(p => {
            p.classList.remove('active');
            const icon = p.querySelector('i');
            if (icon) {
                icon.className = 'bi bi-circle';
            }
        });

        pill.classList.add('active');
        const icon = pill.querySelector('i');
        if (icon) {
            icon.className = 'bi bi-check-circle-fill';
        }

        const branchId = pill.getAttribute('data-branch-id');
        const branchName = pill.getAttribute('data-branch-name');

        document.getElementById('selectedBranchId').value = branchId;

        // Update badge
        const badge = document.getElementById('branchStatusBadge');
        badge.className = 'badge bg-success-subtle text-success border border-success-subtle px-2 py-1';
        badge.textContent = `${branchName} Chosen`;

        // Update left display
        document.getElementById('leftBranchName').textContent = branchName;

        // If items already in cart, update their branch stock
        refreshCartStockForBranch(branchId);
    }

    // 2. Purchase Type Pills (General, Own Stock, Opening Stock)
    function initTypePills() {
        const buttons = document.querySelectorAll('.pos-type-pill');
        const typeInput = document.getElementById('purchaseTypeInput');
        const supplierSection = document.getElementById('supplierSection');
        const paymentRow = document.getElementById('paymentInputsRow');

        buttons.forEach(btn => {
            btn.addEventListener('click', function() {
                buttons.forEach(b => {
                    b.classList.remove('active');
                    const icon = b.querySelector('i');
                    if (icon) icon.className = 'bi bi-circle';
                });

                this.classList.add('active');
                const icon = this.querySelector('i');
                if (icon) icon.className = 'bi bi-record-circle-fill';

                const type = this.getAttribute('data-type');
                typeInput.value = type;

                if (type === 'general') {
                    supplierSection.classList.remove('d-none');
                    paymentRow.classList.remove('d-none');
                } else {
                    // Own Stock or Opening Stock: No supplier or payment required
                    supplierSection.classList.add('d-none');
                    paymentRow.classList.add('d-none');
                }

                recalculateTotals();
            });
        });
    }

    // 3. Universal Product Search Integration
    function initUniversalSearch() {
        UniversalProductSearch.init({
            input: '#universalProductSearchInput',
            container: '#universalProductSearchResults',
            searchUrl: "{{ route('products.search-engine') }}",
            getBranchId: () => document.getElementById('selectedBranchId').value,
            getUseLastPrice: () => document.getElementById('useLastPriceCheckbox').checked,
            onSelect: (product) => addProductToCart(product),
            onScanExact: (product) => addProductToCart(product)
        });
    }

    // 4. Supplier Selection & Balance AJAX
    function initSupplierChange() {
        const supplierSelect = document.getElementById('supplierSelect');
        supplierSelect.addEventListener('change', function() {
            const supplierId = this.value;
            if (!supplierId) {
                currentSupplier = null;
                document.getElementById('supplierBalanceDisplay').textContent = 'Select a supplier';
                document.getElementById('supplierBalanceDisplay').className = 'ms-1 fs-6 text-secondary';
                document.getElementById('supplierInfoDetails').textContent = 'No supplier selected';
                recalculateTotals();
                return;
            }

            fetch(`{{ url('/dashboard/suppliers') }}/${supplierId}/balance`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    currentSupplier = json.data;
                    const balDisplay = document.getElementById('supplierBalanceDisplay');
                    balDisplay.textContent = currentSupplier.formatted_balance;
                    balDisplay.className = currentSupplier.is_due ? 'ms-1 fs-6 text-danger fw-bold' : (currentSupplier.is_advance ? 'ms-1 fs-6 text-success fw-bold' : 'ms-1 fs-6 text-muted');

                    document.getElementById('supplierInfoDetails').textContent = `${currentSupplier.phone || currentSupplier.code} | Limit: ৳ ${currentSupplier.due_limit.toFixed(2)}`;
                    recalculateTotals();
                }
            })
            .catch(err => console.error('Supplier balance fetch error:', err));
        });
    }

    // 5. Add Product to Cart
    function addProductToCart(product) {
        // Check if item already in cart
        const existingIndex = cartItems.findIndex(i => i.id === product.id && i.variation_id === product.variation_id);

        if (existingIndex >= 0) {
            cartItems[existingIndex].quantity += 1;
        } else {
            const price = parseFloat(product.effective_price || product.cost_price || 0);
            cartItems.push({
                id: product.id,
                variation_id: product.variation_id || null,
                name: product.name,
                sku: product.sku,
                barcode: product.barcode,
                unit: product.unit || 'pcs',
                stock: parseFloat(product.stock || 0),
                quantity: 1,
                purchase_price: price,
                selling_price: parseFloat(product.sale_price || 0),
                is_variation: product.is_variation || false
            });
        }

        renderCart();
    }

    function removeCartItem(index) {
        cartItems.splice(index, 1);
        renderCart();
    }

    function updateCartItemQuantity(index, value) {
        const qty = parseFloat(value) || 0;
        cartItems[index].quantity = qty > 0 ? qty : 1;
        renderCart();
    }

    function updateCartItemPrice(index, value) {
        const price = parseFloat(value) || 0;
        cartItems[index].purchase_price = price >= 0 ? price : 0;
        renderCart();
    }

    // 6. Render Cart Table Rows
    function renderCart() {
        const tbody = document.getElementById('cartTableBody');
        const emptyState = document.getElementById('cartEmptyState');

        if (cartItems.length === 0) {
            tbody.innerHTML = '';
            emptyState.style.display = 'block';
            recalculateTotals();
            return;
        }

        emptyState.style.display = 'none';
        let html = '';

        cartItems.forEach((item, idx) => {
            const total = (item.quantity * item.purchase_price).toFixed(2);
            html += `
                <tr>
                    <td>
                        <div class="fw-semibold text-dark text-truncate small">${escapeHtml(item.name)}</div>
                        <div class="text-muted font-monospace" style="font-size:11px;">
                            <span>${escapeHtml(item.barcode)}</span>
                            ${item.sku && item.sku !== '—' ? `<span class="ms-1 text-secondary">| SKU: ${escapeHtml(item.sku)}</span>` : ''}
                        </div>
                        <input type="hidden" name="items[${idx}][product_id]" value="${item.id}">
                        ${item.variation_id ? `<input type="hidden" name="items[${idx}][variation_id]" value="${item.variation_id}">` : ''}
                    </td>
                    <td class="text-center">
                        <span class="badge ${item.stock <= 0 ? 'bg-danger-subtle text-danger' : 'bg-light text-dark border'}" style="font-size:11px;">
                            ${item.stock} ${item.unit}
                        </span>
                    </td>
                    <td class="text-end">
                        <input type="number"
                               step="0.001"
                               min="0.001"
                               class="form-control form-control-sm pos-cart-qty-input d-inline-block text-end"
                               name="items[${idx}][quantity]"
                               value="${item.quantity}"
                               onchange="updateCartItemQuantity(${idx}, this.value)">
                    </td>
                    <td class="text-end">
                        <input type="number"
                               step="0.01"
                               min="0"
                               class="form-control form-control-sm pos-cart-price-input d-inline-block text-end"
                               name="items[${idx}][purchase_price]"
                               value="${item.purchase_price.toFixed(2)}"
                               onchange="updateCartItemPrice(${idx}, this.value)">
                    </td>
                    <td class="text-end fw-bold text-dark font-monospace">
                        ৳ ${total}
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger p-1 px-2 border-0" onclick="removeCartItem(${idx})">
                            <i class="bi bi-trash fs-6"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalculateTotals();
    }

    // 7. Refresh stock values when target branch switches
    function refreshCartStockForBranch(branchId) {
        if (cartItems.length === 0 || !branchId) return;

        cartItems.forEach(item => {
            fetch(`{{ route('products.search-engine') }}?q=${encodeURIComponent(item.barcode)}&exact=1&branch_id=${branchId}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(json => {
                if (json.data && json.data.length > 0) {
                    item.stock = parseFloat(json.data[0].stock || 0);
                    renderCart();
                }
            })
            .catch(() => {});
        });
    }

    // 8. Calculations & Totals
    function initFinancialCalculation() {
        ['discountInput', 'taxInput', 'shippingInput', 'paidAmountInput'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', recalculateTotals);
            }
        });
    }

    function recalculateTotals() {
        let totalQty = 0;
        let totalGross = 0;

        cartItems.forEach(item => {
            totalQty += item.quantity;
            totalGross += (item.quantity * item.purchase_price);
        });

        // Summary strips
        document.getElementById('summaryCartItems').textContent = cartItems.length;
        document.getElementById('summaryCartQuantity').textContent = totalQty.toFixed(3);
        document.getElementById('summaryTotalGross').textContent = totalGross.toFixed(2);

        // Financial calculations
        const discount = parseFloat(document.getElementById('discountInput').value) || 0;
        const tax = parseFloat(document.getElementById('taxInput').value) || 0;
        const shipping = parseFloat(document.getElementById('shippingInput').value) || 0;
        const grandTotal = Math.max(0, totalGross - discount + tax + shipping);

        const paid = parseFloat(document.getElementById('paidAmountInput').value) || 0;
        const due = Math.max(0, grandTotal - paid);

        // Footer display
        document.getElementById('footerItemsCount').textContent = `${cartItems.length} (${totalQty.toFixed(3)} qty)`;
        document.getElementById('footerGrandTotal').textContent = `৳ ${grandTotal.toFixed(2)}`;

        // Purchase due display
        document.getElementById('purchaseDueDisplay').textContent = `৳ ${due.toFixed(2)}`;

        // Projected balance calculation
        const projectedDisplay = document.getElementById('projectedBalanceDisplay');
        const dueWarning = document.getElementById('dueLimitWarning');

        if (currentSupplier) {
            const prevDue = currentSupplier.calculated_balance;
            const newBal = prevDue + due;
            const formattedNew = (newBal >= 0 ? `৳ ${newBal.toFixed(2)} (Due)` : `৳ ${Math.abs(newBal).toFixed(2)} (Advance)`);
            projectedDisplay.textContent = formattedNew;

            if (currentSupplier.due_limit > 0 && newBal > currentSupplier.due_limit) {
                dueWarning.classList.remove('d-none');
            } else {
                dueWarning.classList.add('d-none');
            }
        } else {
            projectedDisplay.textContent = `৳ ${due.toFixed(2)}`;
            dueWarning.classList.add('d-none');
        }
    }

    function resetCart() {
        cartItems = [];
        renderCart();
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Form submit validation
    document.getElementById('purchaseForm').addEventListener('submit', function(e) {
        if (cartItems.length === 0) {
            e.preventDefault();
            alert('Please add at least one product to the stock-in cart.');
            return false;
        }

        const type = document.getElementById('purchaseTypeInput').value;
        const supplierSelect = document.getElementById('supplierSelect');
        if (type === 'general' && (!supplierSelect.value || supplierSelect.value === '')) {
            e.preventDefault();
            alert('Please select a supplier for General Purchase.');
            supplierSelect.focus();
            return false;
        }

        const branchId = document.getElementById('selectedBranchId').value;
        if (!branchId) {
            e.preventDefault();
            alert('Please select a destination godown or branch.');
            return false;
        }
    });
</script>
@endpush
