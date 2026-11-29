@extends('admin.layouts.dashboard')

@section('title', __('messages.edit_supplier') . ' | ' . config('app.name', 'Micro POS'))

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-body">{{ __('messages.edit_supplier') }}</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">{{ __('messages.dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('suppliers.index') }}">{{ __('messages.suppliers') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $supplier->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-journal-text me-1"></i> {{ __('messages.ledger') }}
            </a>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back_to_list') }}
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    {{-- Branch Selection --}}
                    @if($branches->count() > 1)
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.branch') }}</label>
                        <select name="branch_id" class="form-select select2 @error('branch_id') is-invalid @enderror">
                            <option value="">{{ __('messages.all_branches') }}</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ old('branch_id', $supplier->branch_id) == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @endif

                    {{-- Supplier Code --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.supplier_code') }} <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace @error('code') is-invalid @enderror" value="{{ old('code', $supplier->code) }}" required>
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Supplier Name --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.supplier_name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $supplier->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Company Name --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.supplier_company_name') }}</label>
                        <input type="text" name="company_name" class="form-control @error('company_name') is-invalid @enderror" value="{{ old('company_name', $supplier->company_name) }}">
                        @error('company_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Supplier Type --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.supplier_type') }} <span class="text-danger">*</span></label>
                        <select name="supplier_type" class="form-select select2 @error('supplier_type') is-invalid @enderror" required>
                            @foreach($supplierTypes as $key => $type)
                                <option value="{{ $key }}" {{ old('supplier_type', $supplier->supplier_type) === $key ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('supplier_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Phone --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.phone') }}</label>
                        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $supplier->phone) }}">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.email') }}</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $supplier->email) }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- City --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.city') }}</label>
                        <input type="text" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $supplier->city) }}">
                        @error('city')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Opening Balance & Type --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.opening_balance') }}</label>
                        <div class="input-group">
                            <span class="input-group-text">৳</span>
                            <input type="number" step="0.01" min="0" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" value="{{ old('opening_balance', $supplier->opening_balance) }}">
                        </div>
                        <div class="form-text small">{{ __('messages.supplier_opening_balance_help') }}</div>
                        @error('opening_balance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.opening_balance_type') }} <span class="text-danger">*</span></label>
                        <select name="opening_balance_type" class="form-select select2 @error('opening_balance_type') is-invalid @enderror" required>
                            <option value="due" {{ old('opening_balance_type', $supplier->opening_balance_type) === 'due' ? 'selected' : '' }}>{{ __('messages.due') }} (We owe supplier)</option>
                            <option value="advance" {{ old('opening_balance_type', $supplier->opening_balance_type) === 'advance' ? 'selected' : '' }}>{{ __('messages.advance') }} (Supplier owes us / advance paid)</option>
                        </select>
                        @error('opening_balance_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Due Limit --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.due_limit_label') }}</label>
                        <div class="input-group">
                            <span class="input-group-text">৳</span>
                            <input type="number" step="0.01" min="0" name="due_limit" class="form-control @error('due_limit') is-invalid @enderror" value="{{ old('due_limit', $supplier->due_limit) }}">
                        </div>
                        <div class="form-text small">{{ __('messages.due_limit_help') }}</div>
                        @error('due_limit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Active Switch --}}
                    <div class="col-12 col-md-6 d-flex align-items-center">
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="isActiveSwitch" value="1" {{ old('is_active', $supplier->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small" for="isActiveSwitch">{{ __('messages.active_status') }}</label>
                        </div>
                    </div>

                    {{-- Address --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.address') }}</label>
                        <textarea name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier->address) }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Notes --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small">{{ __('messages.notes_label') }}</label>
                        <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $supplier->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-end gap-2">
                    <a href="{{ route('suppliers.index') }}" class="btn btn-secondary btn-sm">{{ __('messages.cancel') }}</a>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> {{ __('messages.update_supplier') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
