@extends('layouts.app')

@section('title', 'Create Promotion')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9 col-lg-8">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">&larr; Back</a>
            <h1 class="h3 mb-0">Create Promotion</h1>
        </div>

        @include('partials._validation_errors')

        <form action="{{ route('promotions.store') }}" method="POST" id="promotion-form">
            @csrf

            {{-- Name --}}
            <div class="mb-3">
                <label for="name" class="form-label">Promotion Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                {{-- Start Date --}}
                <div class="col-md-6 mb-3">
                    <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        class="form-control @error('start_date') is-invalid @enderror"
                        value="{{ old('start_date') }}"
                        required
                    >
                    @error('start_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- End Date --}}
                <div class="col-md-6 mb-3">
                    <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        class="form-control @error('end_date') is-invalid @enderror"
                        value="{{ old('end_date') }}"
                        required
                    >
                    @error('end_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Status --}}
            <div class="mb-4">
                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                <select
                    id="status"
                    name="status"
                    class="form-select @error('status') is-invalid @enderror"
                    required
                >
                    <option value="active"   {{ old('status', 'active') === 'active'   ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Reward Tiers --}}
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h5 class="mb-0">Reward Tiers</h5>
                    <button type="button" class="btn btn-sm btn-outline-success" id="add-tier-btn">+ Add Tier</button>
                </div>

                <div id="tiers-container">
                    @if (old('tiers'))
                        @foreach (old('tiers') as $i => $tier)
                            <div class="tier-row card mb-2">
                                <div class="card-body py-2 px-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label form-label-sm">Referral Threshold <span class="text-danger">*</span></label>
                                            <input
                                                type="number"
                                                name="tiers[{{ $i }}][referral_threshold]"
                                                class="form-control form-control-sm @error('tiers.'.$i.'.referral_threshold') is-invalid @enderror"
                                                value="{{ $tier['referral_threshold'] ?? '' }}"
                                                min="1"
                                                required
                                                placeholder="e.g. 10"
                                            >
                                            @error('tiers.'.$i.'.referral_threshold')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label form-label-sm">Reward Amount <span class="text-danger">*</span></label>
                                            <input
                                                type="number"
                                                name="tiers[{{ $i }}][reward_amount]"
                                                class="form-control form-control-sm @error('tiers.'.$i.'.reward_amount') is-invalid @enderror"
                                                value="{{ $tier['reward_amount'] ?? '' }}"
                                                min="0.01"
                                                step="0.01"
                                                required
                                                placeholder="e.g. 100.00"
                                            >
                                            @error('tiers.'.$i.'.reward_amount')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check mt-3">
                                                <input type="hidden" name="tiers[{{ $i }}][is_incremental]" value="0">
                                                <input
                                                    type="checkbox"
                                                    id="is_incremental_{{ $i }}"
                                                    name="tiers[{{ $i }}][is_incremental]"
                                                    class="form-check-input is-incremental-check"
                                                    value="1"
                                                    {{ !empty($tier['is_incremental']) ? 'checked' : '' }}
                                                >
                                                <label class="form-check-label form-label-sm" for="is_incremental_{{ $i }}">Repeating</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3 increment-step-col" style="{{ !empty($tier['is_incremental']) ? '' : 'display:none' }}">
                                            <label class="form-label form-label-sm">Every N referrals</label>
                                            <input
                                                type="number"
                                                name="tiers[{{ $i }}][increment_step]"
                                                class="form-control form-control-sm"
                                                value="{{ $tier['increment_step'] ?? 10 }}"
                                                min="1"
                                                placeholder="10"
                                            >
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-tier-btn" title="Remove tier">&times;</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        {{-- Default first tier row --}}
                        <div class="tier-row card mb-2">
                            <div class="card-body py-2 px-3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-3">
                                        <label class="form-label form-label-sm">Referral Threshold <span class="text-danger">*</span></label>
                                        <input
                                            type="number"
                                            name="tiers[0][referral_threshold]"
                                            class="form-control form-control-sm"
                                            min="1"
                                            required
                                            placeholder="e.g. 10"
                                        >
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label form-label-sm">Reward Amount <span class="text-danger">*</span></label>
                                        <input
                                            type="number"
                                            name="tiers[0][reward_amount]"
                                            class="form-control form-control-sm"
                                            min="0.01"
                                            step="0.01"
                                            required
                                            placeholder="e.g. 100.00"
                                        >
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-check mt-3">
                                            <input type="hidden" name="tiers[0][is_incremental]" value="0">
                                            <input
                                                type="checkbox"
                                                id="is_incremental_0"
                                                name="tiers[0][is_incremental]"
                                                class="form-check-input is-incremental-check"
                                                value="1"
                                            >
                                            <label class="form-check-label form-label-sm" for="is_incremental_0">Repeating</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 increment-step-col" style="display:none">
                                        <label class="form-label form-label-sm">Every N referrals</label>
                                        <input
                                            type="number"
                                            name="tiers[0][increment_step]"
                                            class="form-control form-control-sm"
                                            value="10"
                                            min="1"
                                            placeholder="10"
                                        >
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-tier-btn" title="Remove tier">&times;</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="form-text">
                    <strong>One-time tiers:</strong> Award once when referral count reaches the threshold.<br>
                    <strong>Repeating tiers:</strong> Award repeatedly — once for every N referrals beyond the threshold (e.g., threshold=100, every 10 → rewards at 110, 120, 130…).
                </div>
            </div>

            {{-- Actions --}}
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create Promotion</button>
                <a href="{{ route('promotions.index') }}" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let tierIndex = {{ old('tiers') ? count(old('tiers')) : 1 }};

        const tiersContainer = document.getElementById('tiers-container');
        const addTierBtn     = document.getElementById('add-tier-btn');

        function buildTierRow(index) {
            return `
            <div class="tier-row card mb-2">
                <div class="card-body py-2 px-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label form-label-sm">Referral Threshold <span class="text-danger">*</span></label>
                            <input type="number" name="tiers[${index}][referral_threshold]" class="form-control form-control-sm" min="1" required placeholder="e.g. 10">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm">Reward Amount <span class="text-danger">*</span></label>
                            <input type="number" name="tiers[${index}][reward_amount]" class="form-control form-control-sm" min="0.01" step="0.01" required placeholder="e.g. 100.00">
                        </div>
                        <div class="col-md-2">
                            <div class="form-check mt-3">
                                <input type="hidden" name="tiers[${index}][is_incremental]" value="0">
                                <input type="checkbox" id="is_incremental_${index}" name="tiers[${index}][is_incremental]" class="form-check-input is-incremental-check" value="1">
                                <label class="form-check-label form-label-sm" for="is_incremental_${index}">Repeating</label>
                            </div>
                        </div>
                        <div class="col-md-3 increment-step-col" style="display:none">
                            <label class="form-label form-label-sm">Every N referrals</label>
                            <input type="number" name="tiers[${index}][increment_step]" class="form-control form-control-sm" value="10" min="1" placeholder="10">
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-tier-btn" title="Remove tier">&times;</button>
                        </div>
                    </div>
                </div>
            </div>`;
        }

        addTierBtn.addEventListener('click', function () {
            tiersContainer.insertAdjacentHTML('beforeend', buildTierRow(tierIndex));
            tierIndex++;
        });

        tiersContainer.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-tier-btn')) {
                const rows = tiersContainer.querySelectorAll('.tier-row');
                if (rows.length > 1) {
                    e.target.closest('.tier-row').remove();
                } else {
                    alert('At least one reward tier row is required.');
                }
            }
        });

        // Toggle increment_step visibility when "Repeating" checkbox changes
        tiersContainer.addEventListener('change', function (e) {
            if (e.target.classList.contains('is-incremental-check')) {
                const row = e.target.closest('.tier-row');
                const stepCol = row.querySelector('.increment-step-col');
                stepCol.style.display = e.target.checked ? '' : 'none';
            }
        });
    })();
</script>
@endpush
