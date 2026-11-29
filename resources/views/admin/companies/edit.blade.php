@extends('admin.layouts.dashboard')

@section('title', 'Edit Company - ' . ($company->trade_name ?: $company->name) . ' | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="container-fluid px-3 px-md-4 py-2">
    <div class="mb-4">
        <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary btn-sm mb-2" style="border-radius: 6px;">
            <i class="bi bi-arrow-left me-1"></i> Back to All Companies
        </a>
        <h3 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-pencil-square text-primary"></i> Edit Company: {{ $company->trade_name ?: $company->name }}
        </h3>
        <p class="text-secondary small mb-0">
            Update company details, subscription duration, plan limits, and store status.
        </p>
    </div>

    <form method="POST" action="{{ route('companies.update', $company) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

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
                                <input type="text" id="companyName" name="name" value="{{ old('name', $company->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="tradeName">Trade Name / Store Display Name</label>
                                <input type="text" id="tradeName" name="trade_name" value="{{ old('trade_name', $company->trade_name) }}" class="form-control @error('trade_name') is-invalid @enderror">
                                @error('trade_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="binInput">BIN (Business Identification No.) <span class="text-danger">*</span></label>
                                <input type="text" id="binInput" name="bin" value="{{ old('bin', $company->bin) }}" class="form-control font-monospace @error('bin') is-invalid @enderror" required>
                                @error('bin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="tinInput">TIN (Taxpayer Identification No.)</label>
                                <input type="text" id="tinInput" name="tin" value="{{ old('tin', $company->tin) }}" class="form-control font-monospace @error('tin') is-invalid @enderror">
                                @error('tin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="businessType">Business Type</label>
                                <select id="businessType" name="business_type" class="form-select">
                                    @foreach($businessTypes as $key => $label)
                                        <option value="{{ $key }}" {{ old('business_type', $company->business_type) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="logoInput">Company Logo</label>
                                @if($company->logo)
                                    <div class="mb-2 d-flex align-items-center gap-2">
                                        <img src="{{ asset('storage/' . $company->logo) }}" alt="Logo" class="rounded border p-1" style="height: 40px; max-width: 100px; object-fit: contain;">
                                        <small class="text-muted">Current Logo</small>
                                    </div>
                                @endif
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
                                <input type="text" id="companyPhone" name="phone" value="{{ old('phone', $company->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="companyEmail">Official Email</label>
                                <input type="email" id="companyEmail" name="email" value="{{ old('email', $company->email) }}" class="form-control @error('email') is-invalid @enderror">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold" for="companyAddress">Registered Address</label>
                                <textarea id="companyAddress" name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $company->address) }}</textarea>
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Subscription & Actions --}}
            <div class="col-12 col-lg-5">
                {{-- Subscription Details --}}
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
                                        <option value="{{ $pKey }}" {{ old('subscription_plan', $company->subscription_plan ?: 'Standard') === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                                    @endforeach
                                </select>
                                @error('subscription_plan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subStatus">Subscription Status <span class="text-danger">*</span></label>
                                <select id="subStatus" name="subscription_status" class="form-select @error('subscription_status') is-invalid @enderror" required>
                                    @foreach($statuses as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" {{ old('subscription_status', $company->subscription_status ?: 'active') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                                @error('subscription_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subStartsAt">Subscription Start Date</label>
                                <input type="date" id="subStartsAt" name="subscription_starts_at" value="{{ old('subscription_starts_at', $company->subscription_starts_at?->format('Y-m-d')) }}" class="form-control">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="subEndsAt">Subscription Expiry Date</label>
                                <input type="date" id="subEndsAt" name="subscription_ends_at" value="{{ old('subscription_ends_at', $company->subscription_ends_at?->format('Y-m-d')) }}" class="form-control @error('subscription_ends_at') is-invalid @enderror">
                                @error('subscription_ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="maxBranches">Max Branches Allowed</label>
                                <input type="number" id="maxBranches" name="max_branches" value="{{ old('max_branches', $company->max_branches ?: 5) }}" min="1" max="999" class="form-control">
                                <small class="text-muted">Limit of branch creation</small>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="maxUsers">Max Staff / Users Allowed</label>
                                <input type="number" id="maxUsers" name="max_users" value="{{ old('max_users', $company->max_users ?: 20) }}" min="1" max="999" class="form-control">
                                <small class="text-muted">Limit of staff creation</small>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch pt-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="companyActiveSwitch" name="is_active" value="1" {{ old('is_active', $company->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="companyActiveSwitch">Store is Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('companies.index') }}" class="btn btn-secondary px-4 py-2" style="border-radius: 8px;">Cancel</a>
                    <button type="submit" class="btn btn-teal px-4 py-2 fw-semibold flex-grow-1 shadow-sm" style="border-radius: 8px;">
                        <i class="bi bi-check-circle me-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
