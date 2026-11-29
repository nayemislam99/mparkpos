@php
    $modalCompanies = \App\Models\Company::with('owner', 'headOfficeBranch')
        ->withCount('branches')
        ->orderBy('name')
        ->get();
    $currentActiveId = session('active_company_id');
@endphp

<div class="modal fade" id="switchTenantModal" tabindex="-1" aria-labelledby="switchTenantModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            {{-- Modal Header --}}
            <div class="modal-header border-bottom py-3 px-4 bg-light" style="border-top-left-radius: 14px; border-top-right-radius: 14px;">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-buildings fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="switchTenantModalLabel">
                            Switch Store (Tenant)
                        </h5>
                        <small class="text-secondary" style="font-size: 0.75rem;">Super Admin Master Multi-Tenant Controls</small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if($currentActiveId)
                        <a href="{{ route('tenants.reset') }}" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-2.5 py-1 fw-semibold shadow-2xs" style="border-radius: 6px; font-size: 0.78rem;">
                            <i class="bi bi-box-arrow-left"></i> Exit to Master View
                        </a>
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            {{-- Modal Body --}}
            <div class="modal-body p-4">
                {{-- Live Search --}}
                <div class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-secondary"><i class="bi bi-search"></i></span>
                        <input type="text" id="tenantModalSearchInput" class="form-control border-start-0 ps-0" placeholder="Quick search by store name, owner, BIN, or phone...">
                    </div>
                </div>

                {{-- Stores List --}}
                <div class="d-flex flex-column gap-2" id="tenantModalList">
                    @foreach($modalCompanies as $comp)
                        @php
                            $isCurrentTenant = (int) $currentActiveId === (int) $comp->id;
                            $owner = $comp->owner;
                            $searchTerms = strtolower($comp->name . ' ' . $comp->trade_name . ' ' . $comp->bin . ' ' . ($owner?->name ?? '') . ' ' . $comp->phone);
                        @endphp
                        <div class="card border rounded-3 p-3 transition-all tenant-modal-card {{ $isCurrentTenant ? 'border-primary bg-primary-subtle' : 'bg-white hover-shadow-sm' }}" 
                             data-search="{{ $searchTerms }}"
                             id="modal-comp-row-{{ $comp->id }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                {{-- Left: Store & Owner details --}}
                                <div class="d-flex align-items-center gap-3 overflow-hidden" style="max-width: 480px;">
                                    @if($comp->logo)
                                        <img src="{{ asset('storage/' . $comp->logo) }}" alt="{{ $comp->name }}" class="rounded-3 border p-1 object-fit-cover shadow-2xs flex-shrink-0" style="width: 46px; height: 46px;">
                                    @else
                                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-2xs flex-shrink-0"
                                             style="width: 46px; height: 46px; font-size: 1.15rem; background: linear-gradient(135deg, #1f2937 0%, #111827 100%);">
                                            {{ strtoupper(substr($comp->trade_name ?: $comp->name, 0, 2)) }}
                                        </div>
                                    @endif

                                    <div class="overflow-hidden">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark fs-6 text-truncate" title="{{ $comp->trade_name ?: $comp->name }}">
                                                {{ $comp->trade_name ?: $comp->name }}
                                            </span>
                                            @if($isCurrentTenant)
                                                <span class="badge bg-success text-white px-2 py-0.5 rounded-pill font-monospace" style="font-size: 0.68rem;">
                                                    <i class="bi bi-check-circle-fill"></i> ACTIVE
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Owner info (User requirement: owner er name sundore kore) --}}
                                        <div class="small mt-0.5 d-flex align-items-center gap-2">
                                            <span class="text-teal fw-semibold">
                                                <i class="bi bi-person-fill"></i> Owner: <strong>{{ $owner?->name ?: 'Not assigned' }}</strong>
                                            </span>
                                            @if($owner?->phone)
                                                <span class="text-muted">• <i class="bi bi-telephone"></i> {{ $owner->phone }}</span>
                                            @endif
                                        </div>

                                        {{-- Branches & Expiry info --}}
                                        <div class="text-secondary small mt-1 d-flex flex-wrap align-items-center gap-2" style="font-size: 0.75rem;">
                                            <span class="badge bg-light text-dark border px-2 py-0.5 rounded">
                                                <i class="bi bi-diagram-3 text-primary"></i> {{ $comp->branches_count }} {{ Str::plural('branch', $comp->branches_count) }}
                                            </span>
                                            <span>•</span>
                                            <span>Sub: <strong class="text-dark">{{ $comp->subscription_plan ?: 'Standard' }}</strong></span>
                                            <span>•</span>
                                            <span>Exp: <strong class="{{ $comp->subscription_ends_at && $comp->subscription_ends_at->isPast() ? 'text-danger' : 'text-dark' }}">{{ $comp->subscription_ends_at ? $comp->subscription_ends_at->format('d M, Y') : 'Lifetime' }}</strong></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right: Active/Inactive Switch & Enter Tenant Button --}}
                                <div class="d-flex align-items-center gap-3">
                                    {{-- Active/Inactive Toggle (User requirement: active inactiv kora jai) --}}
                                    <div class="d-flex flex-column align-items-center" title="Toggle Active / Inactive Status">
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input modal-store-toggle" 
                                                   type="checkbox" 
                                                   role="switch" 
                                                   data-comp-id="{{ $comp->id }}"
                                                   data-comp-name="{{ $comp->trade_name ?: $comp->name }}"
                                                   {{ $comp->is_active ? 'checked' : '' }}
                                                   style="cursor: pointer; width: 2.2em; height: 1.15em;">
                                        </div>
                                        <span class="small fw-semibold mt-0.5 modal-status-label-{{ $comp->id }} {{ $comp->is_active ? 'text-success' : 'text-danger' }}" style="font-size: 0.68rem;">
                                            {{ $comp->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>

                                    {{-- Switch / Enter Button --}}
                                    @if($isCurrentTenant)
                                        <a href="{{ route('dashboard.index') }}" class="btn btn-sm btn-success fw-bold d-flex align-items-center gap-1.5 px-3 py-2 shadow-2xs" style="border-radius: 7px; font-size: 0.8rem;">
                                            <i class="bi bi-speedometer2"></i> Open Dashboard
                                        </a>
                                    @else
                                        <a href="{{ route('tenants.switch', $comp->id) }}" class="btn btn-sm btn-teal fw-bold d-flex align-items-center gap-1.5 px-3 py-2 shadow-2xs" style="border-radius: 7px; font-size: 0.8rem;">
                                            <i class="bi bi-box-arrow-in-right"></i> Enter Tenant
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer border-top py-2.5 px-4 bg-light d-flex align-items-center justify-content-between" style="border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;">
                <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1" style="border-radius: 6px;">
                    <i class="bi bi-grid"></i> Manage All Companies
                </a>
                <a href="{{ route('companies.create') }}" class="btn btn-teal btn-sm fw-semibold d-flex align-items-center gap-1" style="border-radius: 6px;">
                    <i class="bi bi-plus-lg"></i> Add New Company
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Live search inside modal
    var searchInput = document.getElementById('tenantModalSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            var term = (e.target.value || '').toLowerCase();
            document.querySelectorAll('.tenant-modal-card').forEach(function(card) {
                var searchData = card.getAttribute('data-search') || '';
                card.style.display = searchData.includes(term) ? '' : 'none';
            });
        });
    }

    // AJAX active/inactive toggle inside modal
    document.querySelectorAll('.modal-store-toggle').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            var compId = this.getAttribute('data-comp-id');
            var compName = this.getAttribute('data-comp-name');
            var isChecked = this.checked;
            var label = document.querySelector('.modal-status-label-' + compId);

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
                    if (label) {
                        label.textContent = data.is_active ? 'Active' : 'Inactive';
                        label.className = 'small fw-semibold mt-0.5 modal-status-label-' + compId + ' ' + (data.is_active ? 'text-success' : 'text-danger');
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.success(data.message || (compName + ' status updated!'));
                    }
                } else {
                    toggle.checked = !isChecked;
                }
            })
            .catch(function() {
                toggle.checked = !isChecked;
                if (typeof toastr !== 'undefined') {
                    toastr.error('Failed to update status.');
                }
            });
        });
    });
});
</script>
