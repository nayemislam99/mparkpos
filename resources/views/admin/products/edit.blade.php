@extends('admin.layouts.dashboard')

@section('title', 'Edit Product | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="row">
    <div class="col-12 px-4">
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i> Please check errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit product</li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-0 text-body">Edit product: {{ $product->name }}</h4>
            </div>
            <div>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> All Products
                </a>
            </div>
        </div>

        <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data" id="editProductForm">
            @csrf
            @method('PUT')
            <div class="row g-4">
                {{-- Left Main Column --}}
                <div class="col-12 col-xl-8">
                    {{-- Basic details Card --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Basic details</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="prodTitle">Product Title <span class="text-danger">*</span></label>
                                <input type="text" id="prodTitle" name="name" value="{{ old('name', $product->name) }}" class="form-control" required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-4">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-semibold small mb-0" for="prodBrand">Product Brand</label>
                                        <button type="button" class="btn btn-sm btn-teal text-white py-0 px-2 small fw-semibold" data-bs-toggle="modal" data-bs-target="#quickBrandModal">
                                            + New
                                        </button>
                                    </div>
                                    <select id="prodBrand" name="brand_id" class="form-select form-select-sm select2">
                                        <option value="">-- Select Brand --</option>
                                        @foreach($brands as $b)
                                            <option value="{{ $b->id }}" {{ (old('brand_id', $product->brand_id) == $b->id) ? 'selected' : '' }}>{{ $b->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-semibold small mb-0" for="prodCat">Product Category</label>
                                        <button type="button" class="btn btn-sm btn-teal text-white py-0 px-2 small fw-semibold" data-bs-toggle="modal" data-bs-target="#quickCatModal">
                                            + New
                                        </button>
                                    </div>
                                    <select id="prodCat" name="category_id" class="form-select form-select-sm select2">
                                        <option value="">-- Select Category --</option>
                                        @foreach($categories as $c)
                                            <option value="{{ $c->id }}" {{ (old('category_id', $product->category_id) == $c->id) ? 'selected' : '' }}>{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-semibold small mb-0" for="prodUnit">Unit Type <span class="text-danger">*</span></label>
                                        <button type="button" class="btn btn-sm btn-teal text-white py-0 px-2 small fw-semibold" data-bs-toggle="modal" data-bs-target="#quickUnitModal">
                                            + New
                                        </button>
                                    </div>
                                    <select id="prodUnit" name="unit_id" class="form-select form-select-sm select2" required>
                                        <option value="">-- Select Unit Type --</option>
                                        @foreach($unitTypes as $u)
                                            <option value="{{ $u->id }}" {{ (old('unit_id', $product->unit_id) == $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold" for="purchasePrice">Purchase Price <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">Tk</span>
                                        <input type="number" step="0.01" min="0" id="purchasePrice" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold" for="sellingPrice">Selling Price <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">Tk</span>
                                        <input type="number" step="0.01" min="0" id="sellingPrice" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- More pricing Card (Alternative selling prices) --}}
                    @php
                        $existingAltPrices = is_array($product->alternative_prices) ? $product->alternative_prices : [];
                    @endphp
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fw-bold text-body">More pricing</span>
                                <small class="text-muted d-block">Alternative selling prices</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-teal text-white fw-semibold" id="addPriceRowBtn">
                                + Add price
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table class="table table-borderless align-middle mb-0" id="altPriceTable">
                                    <thead>
                                        <tr class="text-muted small border-bottom">
                                            <th>Label (e.g. Wholesale, Special)</th>
                                            <th style="width: 180px;">Price (Tk)</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="altPriceRows">
                                        @forelse($existingAltPrices as $alt)
                                            <tr>
                                                <td>
                                                    <input type="text" name="alternative_labels[]" value="{{ $alt['label'] ?? '' }}" class="form-control form-control-sm" placeholder="e.g. Wholesale">
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" min="0" name="alternative_prices[]" value="{{ $alt['price'] ?? '' }}" class="form-control form-control-sm" placeholder="0.00">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-danger border-0 remove-price-row">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td>
                                                    <input type="text" name="alternative_labels[]" class="form-control form-control-sm" placeholder="e.g. Wholesale">
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" min="0" name="alternative_prices[]" class="form-control form-control-sm" placeholder="0.00">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-danger border-0 remove-price-row">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted">Saved together with the product.</small>
                        </div>
                    </div>

                    {{-- Discount, VAT and income tax Card --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Discount, VAT and income tax</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold text-muted d-block">Discount Status</label>
                                    <div class="btn-group btn-group-sm w-100" role="group">
                                        <input type="radio" class="btn-check" name="discount_status" id="discFlat" value="flat" {{ old('discount_status', $product->discount_status) === 'flat' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="discFlat">Flat</label>
                                        <input type="radio" class="btn-check" name="discount_status" id="discPct" value="percent" {{ old('discount_status', $product->discount_status) === 'percent' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="discPct">Percent</label>
                                        <input type="radio" class="btn-check" name="discount_status" id="discNo" value="no" {{ old('discount_status', $product->discount_status) === 'no' || !old('discount_status', $product->discount_status) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="discNo">No</label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold text-muted d-block">Vat Status</label>
                                    <div class="btn-group btn-group-sm w-100" role="group">
                                        <input type="radio" class="btn-check" name="vat_status" id="vatYes" value="1" {{ old('vat_status', $product->vat_status) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="vatYes">Yes</label>
                                        <input type="radio" class="btn-check" name="vat_status" id="vatNo" value="0" {{ !old('vat_status', $product->vat_status) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="vatNo">No</label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold text-muted d-block">IT Status</label>
                                    <div class="btn-group btn-group-sm w-100" role="group">
                                        <input type="radio" class="btn-check" name="it_status" id="itYes" value="1" {{ old('it_status', $product->it_status) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="itYes">Yes</label>
                                        <input type="radio" class="btn-check" name="it_status" id="itNo" value="0" {{ !old('it_status', $product->it_status) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary" for="itNo">No</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Description Card --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Description</span>
                        </div>
                        <div class="card-body p-4">
                            <textarea name="description" class="form-control" rows="4" placeholder="Product description, technical specifications, notes...">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Right Column --}}
                <div class="col-12 col-xl-4">
                    {{-- Image Card --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Product Image</span>
                        </div>
                        <div class="card-body p-4 text-center">
                            @if($product->image)
                                <div class="mb-3">
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="img-thumbnail" style="max-height: 120px; object-fit: contain;">
                                </div>
                            @endif
                            <div class="border rounded p-3 bg-light mb-2 position-relative" style="min-height: 100px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                <i class="bi bi-image fs-2 text-secondary mb-1"></i>
                                <span class="fw-semibold text-primary small">Upload new image</span>
                                <small class="text-muted" style="font-size: 0.75rem;">JPG, PNG or WEBP (Max 2MB)</small>
                                <input type="file" name="image" class="form-control position-absolute w-100 h-100 opacity-0 top-0 start-0" style="cursor: pointer;" accept="image/*">
                            </div>
                        </div>
                    </div>

                    {{-- Barcode and SKU Card --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Barcode and SKU</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="barcodeInput">Barcode</label>
                                <input type="text" id="barcodeInput" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="form-control form-control-sm mb-2">
                                <button type="button" class="btn btn-sm btn-teal text-white w-100 fw-semibold" id="genBarcodeBtn">
                                    Generate New Barcode
                                </button>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="skuInput">SKU</label>
                                <input type="text" id="skuInput" name="sku" value="{{ old('sku', $product->sku) }}" class="form-control form-control-sm mb-2">
                                <button type="button" class="btn btn-sm btn-teal text-white w-100 fw-semibold" id="genSkuBtn">
                                    Generate New SKU
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Stock alert and status --}}
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <span class="fw-bold text-body">Stock Alert &amp; Status</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="alertQtyInput">Alert Quantity</label>
                                <input type="number" id="alertQtyInput" name="alert_quantity" value="{{ old('alert_quantity', $product->alert_quantity) }}" class="form-control form-control-sm">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold d-block">Warranty available</label>
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <input type="radio" class="btn-check" name="has_warranty" id="warrYes" value="1" {{ old('has_warranty', $product->has_warranty) ? 'checked' : '' }}>
                                    <label class="btn btn-outline-secondary" for="warrYes">Yes</label>
                                    <input type="radio" class="btn-check" name="has_warranty" id="warrNo" value="0" {{ !old('has_warranty', $product->has_warranty) ? 'checked' : '' }}>
                                    <label class="btn btn-outline-secondary" for="warrNo">No</label>
                                </div>
                            </div>

                            <div class="mb-3 pt-2 border-top">
                                <label class="form-label small fw-semibold d-block">Product Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="productIsActive" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="productIsActive">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Submit Buttons --}}
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success-pos text-white fw-bold py-2 shadow-sm">
                            <i class="bi bi-check-circle me-1"></i> Update Product
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Quick Modals for Brand, Category, Unit --}}
<div class="modal fade" id="quickBrandModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" id="quickBrandForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">New Brand</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="quickBrandName" class="form-control form-control-sm" required placeholder="Brand Name">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal text-white btn-sm">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="quickCatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" id="quickCatForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">New Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="quickCatName" class="form-control form-control-sm" required placeholder="Category Name">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal text-white btn-sm">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="quickUnitModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" id="quickUnitForm">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">New Unit Type</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="quickUnitName" class="form-control form-control-sm" required placeholder="Unit Name (e.g. Kg, Pcs)">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal text-white btn-sm">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
    // Add Alternative price row
    document.getElementById('addPriceRowBtn')?.addEventListener('click', function () {
        var tbody = document.getElementById('altPriceRows');
        var tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <input type="text" name="alternative_labels[]" class="form-control form-control-sm" placeholder="e.g. Retail, Staff">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="alternative_prices[]" class="form-control form-control-sm" placeholder="0.00">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0 remove-price-row">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-price-row')) {
            var row = e.target.closest('tr');
            if (document.querySelectorAll('#altPriceRows tr').length > 1) {
                row.remove();
            } else {
                row.querySelectorAll('input').forEach(inp => inp.value = '');
            }
        }
    });

    // Generate SKU
    document.getElementById('genSkuBtn')?.addEventListener('click', function () {
        fetch('{{ route('products.generate-sku') }}')
            .then(res => res.json())
            .then(data => {
                if (data.sku) document.getElementById('skuInput').value = data.sku;
            });
    });

    // Generate Barcode
    document.getElementById('genBarcodeBtn')?.addEventListener('click', function () {
        fetch('{{ route('products.generate-barcode') }}')
            .then(res => res.json())
            .then(data => {
                if (data.barcode) document.getElementById('barcodeInput').value = data.barcode;
            });
    });
</script>
@endpush
