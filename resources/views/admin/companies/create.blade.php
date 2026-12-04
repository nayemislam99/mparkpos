@extends('admin.layouts.dashboard')

@section('title', 'Add New Company | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="container-fluid px-3 px-md-4 py-2">
    <div class="mb-4">
        <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary btn-sm mb-2" style="border-radius: 6px;">
            <i class="bi bi-arrow-left me-1"></i> Back to All Companies
        </a>
        <h3 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-building-add text-primary"></i> Add New Company / Tenant Store
        </h3>
        <p class="text-secondary small mb-0">
            Create a new company tenant with custom subscription, branch limits, and optional initial administrator.
        </p>
    </div>

    <form method="POST" action="{{ route('companies.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="row g-4">
            {{-- Left Column: Identity & Contact --}}
            <div class="col-12 col-lg-7">
                {{-- Basic Identity --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle text-primary"></i> Company Identity & Tax Details
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="companyName">Legal Company Name <span class="text-danger">*</span></label>
                                <input type="text" id="companyName" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Acme Retail Ltd." required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="tradeName">Trade Name / Store Display Name</label>
                                <input type="text" id="tradeName" name="trade_name" value="{{ old('trade_name') }}" class="form-control @error('trade_name') is-invalid @enderror" placeholder="e.g. Acme Super Shop">
                                @error('trade_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="binInput">BIN (Business Identification No.) <span class="text-danger">*</span></label>
                                <input type="text" id="binInput" name="bin" value="{{ old('bin') }}" class="form-control font-monospace @error('bin') is-invalid @enderror" placeholder="e.g. 001234567-0101" required>
                                @error('bin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="tinInput">TIN (Taxpayer Identification No.)</label>
                                <input type="text" id="tinInput" name="tin" value="{{ old('tin') }}" class="form-control font-monospace @error('tin') is-invalid @enderror" placeholder="e.g. 123456789012">
                                @error('tin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="businessType">Business Type</label>
                                <select id="businessType" name="business_type" class="form-select">
                                    @foreach($businessTypes as $key => $label)
                                        <option value="{{ $key }}" {{ old('business_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="logoInput">Company Logo</label>
                                <input type="file" id="logoInput" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                                @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Contact Information --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt text-teal"></i> Contact Information
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="companyPhone">Official Phone</label>
                                <input type="text" id="companyPhone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="e.g. 01700000000">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="companyEmail">Official Email</label>
                                <input type="email" id="companyEmail" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="contact@example.com">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold" for="companyAddress">Registered Address</label>
                                <textarea id="companyAddress" name="address" rows="2" class="form-control @error('address') is-invalid @enderror" placeholder="Full address of the head office / store...">{{ old('address') }}</textarea>
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Subscription & Quick Setup --}}
            <div class="col-12 col-lg-5">
                {{-- Subscription Details (User requirement: subscription dates & limits) --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-credit-card-2-front text-primary"></i> Subscription & Limits
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subPlan">Subscription Plan <span class="text-danger">*</span></label>
                                <select id="subPlan" name="subscription_plan" class="form-select @error('subscription_plan') is-invalid @enderror" required>
                                    @foreach($plans as $pKey => $pLabel)
                                        <option value="{{ $pKey }}" {{ old('subscription_plan', 'Standard') === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                                    @endforeach
                                </select>
                                @error('subscription_plan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subStatus">Subscription Status <span class="text-danger">*</span></label>
                                <select id="subStatus" name="subscription_status" class="form-select @error('subscription_status') is-invalid @enderror" required>
                                    @foreach($statuses as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" {{ old('subscription_status', 'active') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                                @error('subscription_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subStartsAt">Subscription Start Date</label>
                                <input type="date" id="subStartsAt" name="subscription_starts_at" value="{{ old('subscription_starts_at', date('Y-m-d')) }}" class="form-control">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subEndsAt">Subscription Expiry Date <span class="text-danger">*</span></label>
                                <input type="date" id="subEndsAt" name="subscription_ends_at" value="{{ old('subscription_ends_at', date('Y-m-d', strtotime('+1 year'))) }}" class="form-control @error('subscription_ends_at') is-invalid @enderror" required>
                                @error('subscription_ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="maxBranches">Max Branches Allowed</label>
                                <input type="number" id="maxBranches" name="max_branches" value="{{ old('max_branches', 5) }}" min="1" max="999" class="form-control">
                                <small class="text-muted">Limit of branch creation</small>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="maxUsers">Max Staff / Users Allowed</label>
                                <input type="number" id="maxUsers" name="max_users" value="{{ old('max_users', 20) }}" min="1" max="999" class="form-control">
                                <small class="text-muted">Limit of staff creation</small>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch pt-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="companyActiveSwitch" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="companyActiveSwitch">Activate Store Immediately</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Setup (Head Office Branch & Owner Account) --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: linear-gradient(135deg, #ffffff 0%, #f9fcfa 100%);">
                    <div class="card-header bg-transparent border-bottom py-3 px-4">
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-magic text-success"></i> Quick Store Provisioning
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        {{-- Head Office Branch --}}
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="createHeadOfficeCheck" name="create_head_office" value="1" {{ old('create_head_office', '1') ? 'checked' : '' }} onchange="document.getElementById('hoNameWrapper').style.display = this.checked ? 'block' : 'none';">
                            <label class="form-check-label fw-semibold text-dark" for="createHeadOfficeCheck">
                                Automatically Create Head Office Branch
                            </label>
                        </div>
                        <div id="hoNameWrapper" class="mb-3 ps-4" style="{{ old('create_head_office', '1') ? '' : 'display: none;' }}">
                            <label class="form-label small text-secondary">Branch Name (Optional)</label>
                            <input type="text" name="head_office_name" value="{{ old('head_office_name') }}" class="form-control form-control-sm" placeholder="e.g. Main Branch / Head Office">
                        </div>

                        <hr class="my-3">

                        {{-- Store Owner User --}}
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="createOwnerCheck" name="create_owner" value="1" {{ old('create_owner', '1') ? 'checked' : '' }} onchange="document.getElementById('ownerFieldsWrapper').style.display = this.checked ? 'block' : 'none';">
                            <label class="form-check-label fw-semibold text-dark" for="createOwnerCheck">
                                Create Store Admin (Company Owner) User
                            </label>
                        </div>
                        <div id="ownerFieldsWrapper" class="ps-4" style="{{ old('create_owner', '1') ? '' : 'display: none;' }}">
                            <div class="mb-2">
                                <label class="form-label small text-secondary">Owner Full Name</label>
                                <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="form-control form-control-sm" placeholder="e.g. Store Owner">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small text-secondary">Owner Login Email</label>
                                <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="form-control form-control-sm" placeholder="owner@storedomain.com">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small text-secondary">Owner Login Password</label>
                                <input type="password" name="owner_password" class="form-control form-control-sm" placeholder="Minimum 6 characters">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('companies.index') }}" class="btn btn-secondary px-4 py-2" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn btn-teal px-4 py-2 fw-semibold flex-grow-1 shadow-sm" style="border-radius: 8px;">
                        <i class="bi bi-check-circle me-1"></i> Create Company & Setup Store
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
