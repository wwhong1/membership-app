@extends('layouts.app')

@section('title', 'Register Member')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">

        <h1 class="h3 mb-4">Register New Member</h1>

        @include('partials._validation_errors')

        <form action="{{ route('members.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- Name --}}
            <div class="mb-3">
                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                    autocomplete="name"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email') }}"
                    required
                    maxlength="255"
                    autocomplete="email"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Password --}}
            <div class="mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                    autocomplete="new-password"
                >
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Password Confirmation --}}
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control"
                    required
                    autocomplete="new-password"
                >
            </div>

            {{-- Referral Code (optional) --}}
            <div class="mb-3">
                <label for="referral_code" class="form-label">Referral Code <span class="text-muted">(optional)</span></label>
                <input
                    type="text"
                    id="referral_code"
                    name="referral_code"
                    class="form-control @error('referral_code') is-invalid @enderror"
                    value="{{ old('referral_code') }}"
                    maxlength="255"
                    autocomplete="off"
                >
                @error('referral_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Enter the referral code of an approved member who referred you.</div>
            </div>

            {{-- Profile Image (optional) --}}
            <div class="mb-4">
                <label for="profile_image" class="form-label">Profile Image <span class="text-muted">(optional)</span></label>
                <input
                    type="file"
                    id="profile_image"
                    name="profile_image"
                    class="form-control @error('profile_image') is-invalid @enderror"
                    accept="image/jpeg,image/png,image/gif"
                >
                @error('profile_image')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Accepted formats: JPEG, PNG, GIF. Maximum size: 2 MB.</div>
            </div>

            {{-- Actions --}}
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Register</button>
                <a href="{{ route('members.index') }}" class="btn btn-secondary">Cancel</a>
            </div>

        </form>

    </div>
</div>
@endsection
