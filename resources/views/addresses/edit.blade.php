@extends('layouts.app')

@section('title', 'Edit Address')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9 col-lg-8">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">&larr; Back</a>
            <h1 class="h3 mb-0">Edit Address for {{ $member->name }}</h1>
        </div>

        @include('partials._validation_errors')

        <form action="{{ route('addresses.update', [$member, $address]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Address Type --}}
            <div class="mb-3">
                <label for="address_type_id" class="form-label">Address Type <span class="text-danger">*</span></label>
                <select
                    id="address_type_id"
                    name="address_type_id"
                    class="form-select @error('address_type_id') is-invalid @enderror"
                    required
                >
                    <option value="">— Select address type —</option>
                    @foreach ($addressTypes as $type)
                        <option value="{{ $type->id }}" {{ old('address_type_id', $address->address_type_id) == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                @error('address_type_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Address Line 1 --}}
            <div class="mb-3">
                <label for="address_line_1" class="form-label">Address Line 1 <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="address_line_1"
                    name="address_line_1"
                    class="form-control @error('address_line_1') is-invalid @enderror"
                    value="{{ old('address_line_1', $address->address_line_1) }}"
                    required
                    maxlength="255"
                    placeholder="Street address, P.O. box, etc."
                >
                @error('address_line_1')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Address Line 2 --}}
            <div class="mb-3">
                <label for="address_line_2" class="form-label">Address Line 2</label>
                <input
                    type="text"
                    id="address_line_2"
                    name="address_line_2"
                    class="form-control @error('address_line_2') is-invalid @enderror"
                    value="{{ old('address_line_2', $address->address_line_2 ?? '') }}"
                    maxlength="255"
                    placeholder="Apartment, suite, unit, building, floor, etc."
                >
                @error('address_line_2')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                {{-- City --}}
                <div class="col-md-6 mb-3">
                    <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="city"
                        name="city"
                        class="form-control @error('city') is-invalid @enderror"
                        value="{{ old('city', $address->city) }}"
                        required
                        maxlength="100"
                    >
                    @error('city')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- State --}}
                <div class="col-md-6 mb-3">
                    <label for="state" class="form-label">State / Province</label>
                    <input
                        type="text"
                        id="state"
                        name="state"
                        class="form-control @error('state') is-invalid @enderror"
                        value="{{ old('state', $address->state ?? '') }}"
                        maxlength="100"
                    >
                    @error('state')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row">
                {{-- Postcode --}}
                <div class="col-md-6 mb-3">
                    <label for="postcode" class="form-label">Postcode / ZIP</label>
                    <input
                        type="text"
                        id="postcode"
                        name="postcode"
                        class="form-control @error('postcode') is-invalid @enderror"
                        value="{{ old('postcode', $address->postcode ?? '') }}"
                        maxlength="20"
                    >
                    @error('postcode')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Country --}}
                <div class="col-md-6 mb-3">
                    <label for="country" class="form-label">Country <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="country"
                        name="country"
                        class="form-control @error('country') is-invalid @enderror"
                        value="{{ old('country', $address->country) }}"
                        required
                        maxlength="100"
                    >
                    @error('country')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Proof of Address --}}
            <div class="mb-4">
                <label for="proof_of_address" class="form-label">Proof of Address</label>

                {{-- Show existing document if present --}}
                @php
                    $existingDoc = $address->documents->first();
                @endphp
                @if ($existingDoc)
                    <div class="mb-2">
                        <span class="text-muted small">Current file:</span>
                        <a href="{{ asset('storage/' . $existingDoc->storage_path) }}" target="_blank" class="small">
                            {{ $existingDoc->original_filename }}
                        </a>
                        <span class="text-muted small">(uploading a new file will add an additional document)</span>
                    </div>
                @endif

                <input
                    type="file"
                    id="proof_of_address"
                    name="proof_of_address"
                    class="form-control @error('proof_of_address') is-invalid @enderror"
                    accept=".jpeg,.jpg,.png,.pdf"
                >
                <div class="form-text">Optional. Accepted formats: JPEG, PNG, PDF. Max size: 5 MB.</div>
                @error('proof_of_address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Actions --}}
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Update Address</button>
                <a href="javascript:history.back()" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
    </div>
</div>
@endsection
