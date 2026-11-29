@if(auth()->check() && auth()->user()->isSuperAdmin())
    @php
        $activeCompanyId = session('active_company_id');
        $activeCompany = $activeCompanyId ? \App\Models\Company::find($activeCompanyId) : null;
    @endphp

    @if($activeCompany)
        <div class="sidebar-tenant-bottom border-top px-2.5 py-2" 
             style="background: #141210; border-color: rgba(255, 255, 255, 0.08) !important; z-index: 1020;">
            <div class="d-flex align-items-center justify-content-between p-2 rounded-2 border transition-all" 
                 style="background: linear-gradient(135deg, rgba(13, 148, 136, 0.18) 0%, rgba(15, 23, 42, 0.5) 100%); border-color: rgba(13, 148, 136, 0.45) !important;">
                <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                    <div class="rounded-2 d-flex align-items-center justify-content-center text-teal flex-shrink-0" 
                         style="width: 28px; height: 28px; background: rgba(13, 148, 136, 0.25);">
                        <i class="bi bi-shop fs-6"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-bold text-white text-truncate" style="font-size: 0.8rem; line-height: 1.2;" title="{{ $activeCompany->trade_name ?: $activeCompany->name }}">
                            {{ $activeCompany->trade_name ?: $activeCompany->name }}
                        </div>
                        <div class="text-teal small d-flex align-items-center gap-1 mt-0.5" style="font-size: 0.68rem;">
                            <span class="d-inline-block rounded-circle bg-success" style="width: 6px; height: 6px;"></span>
                            <span class="text-truncate">Active Store</span>
                        </div>
                    </div>
                </div>
                <a href="{{ route('tenants.reset') }}" 
                   class="btn btn-xs btn-outline-danger py-1 px-2.5 rounded-2 text-decoration-none flex-shrink-0 fw-semibold shadow-2xs d-flex align-items-center gap-1" 
                   style="font-size: 0.72rem; border-color: rgba(239, 68, 68, 0.55); color: #fca5a5;" 
                   title="Exit to Master View">
                    <i class="bi bi-box-arrow-left"></i> Exit
                </a>
            </div>
        </div>
    @endif
@endif
