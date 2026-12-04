@extends('admin.layouts.dashboard')

@section('title', 'Company & Tenant Management | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="container-fluid px-3 px-md-4 py-2">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-buildings text-primary"></i> Company &amp; Store Management
            </h3>
            <p class="text-secondary small mb-0">
                Super Admin Store Switcher, Multi-Tenant Stores, Owner Profiles &amp; Subscription Controls
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if(session('active_company_id'))
                <a href="{{ route('tenants.reset') }}" class="btn btn-outline-danger d-flex align-items-center gap-1.5 px-3 py-2 fw-semibold shadow-sm" style="border-radius: 8px;">
                    <i class="bi bi-box-arrow-left"></i> Exit to Master View
                </a>
            @endif
            <a href="{{ route('companies.create') }}" class="btn btn-teal d-flex align-items-center gap-1.5 px-3 py-2 fw-semibold shadow-sm" style="border-radius: 8px;">
                <i class="bi bi-plus-lg"></i> Add New Company
            </a>
        </div>
    </div>

    {{-- Operating Tenant Banner if in Tenant Mode --}}
    @if(session('active_company_id'))
        @php
            $currentOperatingComp = \App\Models\Company::find(session('active_company_id'));
        @endphp
        @if($currentOperatingComp)
            <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 p-3" style="border-radius: 12px; background: linear-gradient(135deg, #e0f2fe 0%, #f0fdf4 100%);">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle bg-teal text-white p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-shop fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark">
                            Currently Operating Inside: <span class="text-teal">{{ $currentOperatingComp->trade_name ?: $currentOperatingComp->name }}</span>
                        </div>
                        <small class="text-secondary">Your actions and data queries are scoped to this store. You can switch to any other store below or return to master view.</small>
                    </div>
                </div>
                <a href="{{ route('tenants.reset') }}" class="btn btn-sm btn-outline-danger px-3 py-1.5 fw-semibold d-flex align-items-center gap-1" style="border-radius: 7px;">
                    <i class="bi bi-box-arrow-left"></i> Return to Master View
                </a>
            </div>
        @endif
    @endif

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);">
                <div class="card-body p-3.5 d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-building"></i>
                    </div>
                    <div>
                        <div class="text-secondary small fw-medium text-uppercase">Total Stores</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['total'] }}</h4>
                        <span class="text-success small fw-semibold"><i class="bi bi-check2-circle"></i> {{ $stats['active'] }} Active</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #ffffff 0%, #f4fbf7 100%);">
                <div class="card-body p-3.5 d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-teal bg-opacity-10 text-teal d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div>
                        <div class="text-secondary small fw-medium text-uppercase">Total Branches</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['total_branches'] }}</h4>
                        <span class="text-secondary small">Across all registered stores</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #ffffff 0%, #fffbf2 100%);">
                <div class="card-body p-3.5 d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="text-secondary small fw-medium text-uppercase">Expiring Soon</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['expiring_soon'] }}</h4>
                        <span class="text-warning small fw-semibold">Within next 30 days</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #ffffff 0%, #fff5f5 100%);">
                <div class="card-body p-3.5 d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-exclamation-octagon"></i>
                    </div>
                    <div>
                        <div class="text-secondary small fw-medium text-uppercase">Expired Subscriptions</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['expired'] }}</h4>
                        <span class="text-danger small fw-semibold">Needs renewal</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Unified DataTable Container (Pure Page) --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="dt-scope">
                {{-- Filter Tabs --}}
                <div id="companyFilters" class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-dark px-3 py-1.5 fw-semibold js-comp-tab active" data-status="" style="border-radius: 6px;">
                            All Stores ({{ $stats['total'] }})
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5 fw-semibold js-comp-tab" data-status="1" style="border-radius: 6px;">
                            Active ({{ $stats['active'] }})
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5 fw-semibold js-comp-tab" data-status="0" style="border-radius: 6px;">
                            Inactive ({{ $stats['total'] - $stats['active'] }})
                        </button>
                        <input type="hidden" id="companyActiveFilter" class="dt-filter" data-filter-key="is_active" value="">
                    </div>
                </div>

                <table
                    id="dt-companies"
                    class="table table-hover align-middle w-100 js-yajra-dt"
                    data-dt-key="companies"
                    data-dt-responsive-control="true"
                    data-dt-filter-scope="#companyFilters"
                    data-page-length="25"
                    data-dt-order='[[1,"asc"]]'
                    data-dt-html-columns='["store_display","owner_display","branches_display","plan_display","days_left_display","status_display","actions"]'
                    data-dt-columns='[
                        {"data":"DT_RowIndex","name":"DT_RowIndex","title":"#","orderable":false,"searchable":false,"responsivePriority":1},
                        {"data":"store_display","name":"name","title":"Store / Company","responsivePriority":2},
                        {"data":"owner_display","name":"owner","title":"Owner","orderable":false,"searchable":false,"responsivePriority":20},
                        {"data":"branches_display","name":"branches","title":"Branches","orderable":false,"searchable":false,"responsivePriority":30},
                        {"data":"plan_display","name":"subscription_plan","title":"Plan","responsivePriority":25},
                        {"data":"days_left_display","name":"subscription_ends_at","title":"Days Left","responsivePriority":10},
                        {"data":"status_display","name":"is_active","title":"Status","responsivePriority":15},
                        {"data":"actions","name":"actions","title":"Action","orderable":false,"searchable":false,"responsivePriority":1}
                    ]'>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filter tab handler (All, Active, Inactive)
    $(document).on('click', '.js-comp-tab', function () {
        $('.js-comp-tab').removeClass('btn-dark active').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('btn-dark active');

        var status = $(this).data('status');
        $('#companyActiveFilter').val(status);

        var dt = $('#dt-companies').DataTable();
        dt.ajax.reload();
    });

    // AJAX Active / Inactive status toggle switch (User requirement: active inactiv kora jai)
    $(document).on('change', '.status-toggle-switch', function() {
        var compId = $(this).data('company-id');
        var compName = $(this).data('company-name');
        var isChecked = this.checked;
        var $label = $('.status-label-' + compId);

        fetch('{{ url('/dashboard/companies') }}/' + compId + '/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                $label.text(data.is_active ? 'Active' : 'Inactive');
                $label.removeClass('text-success text-danger').addClass(data.is_active ? 'text-success' : 'text-danger');
                var msg = data.message || (compName + ' status updated successfully!');
                if (typeof showToast === 'function') {
                    showToast('success', msg);
                } else if (typeof toastr !== 'undefined') {
                    toastr.success(msg);
                }
            } else {
                this.checked = !isChecked;
                var errMsg = data.message || 'Failed to update status.';
                if (typeof showToast === 'function') {
                    showToast('error', errMsg);
                } else if (typeof toastr !== 'undefined') {
                    toastr.error(errMsg);
                }
            }
        }.bind(this))
        .catch(function() {
            this.checked = !isChecked;
            if (typeof showToast === 'function') {
                showToast('error', 'Network error while updating status.');
            } else if (typeof toastr !== 'undefined') {
                toastr.error('Network error while updating status.');
            }
        }.bind(this));
    });
});
</script>
@endpush
