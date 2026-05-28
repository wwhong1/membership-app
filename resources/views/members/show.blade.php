@extends('layouts.app')

@section('title', $member->name . ' — Member Profile')

@section('content')
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">&larr; Back to List</a>
    <h1 class="h3 mb-0">{{ $member->name }}</h1>
    @php
        $badgeClass = match ($member->status) {
            'approved'   => 'bg-success',
            'rejected'   => 'bg-danger',
            'terminated' => 'bg-secondary',
            default      => 'bg-warning text-dark',
        };
    @endphp
    <span class="badge {{ $badgeClass }}">{{ ucfirst($member->status) }}</span>
</div>

<div class="row">
    {{-- Profile Information --}}
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header"><strong>Profile Information</strong></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8">{{ $member->name }}</dd>

                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8">{{ $member->email }}</dd>

                    <dt class="col-sm-4">Referral Code</dt>
                    <dd class="col-sm-8"><code>{{ $member->referral_code }}</code></dd>

                    <dt class="col-sm-4">Referrer</dt>
                    <dd class="col-sm-8">
                        @if ($referrer)
                            {{ $referrer->name }} <span class="text-muted small">({{ $referrer->referral_code }})</span>
                        @else
                            <span class="text-muted">No referrer</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4">Direct Referrals</dt>
                    <dd class="col-sm-8">{{ $directReferralCount }}</dd>

                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge {{ $badgeClass }}">{{ ucfirst($member->status) }}</span>
                    </dd>

                    <dt class="col-sm-4">Registered</dt>
                    <dd class="col-sm-8">{{ $member->created_at->format('d M Y, H:i') }}</dd>
                </dl>
            </div>
            <div class="card-footer d-flex gap-2">
                <a href="{{ route('members.edit', $member) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Are you sure?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Status Change --}}
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header"><strong>Change Status</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('members.updateStatus', $member) }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-2 align-items-end">
                        <div class="col">
                            <label for="status" class="form-label">New Status</label>
                            <select name="status" id="status" class="form-select">
                                @foreach (['pending', 'approved', 'rejected', 'terminated'] as $s)
                                    <option value="{{ $s }}" {{ $member->status === $s ? 'selected' : '' }}>
                                        {{ ucfirst($s) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Profile Image Documents --}}
<div class="card mb-4">
    <div class="card-header"><strong>Profile Images</strong></div>
    <div class="card-body">
        @if ($documents->isEmpty())
            <p class="text-muted mb-0">No profile images uploaded.</p>
        @else
            <div class="row g-3">
                @foreach ($documents as $doc)
                    <div class="col-auto">
                        <a href="{{ asset('storage/' . $doc->storage_path) }}" target="_blank">
                            <img
                                src="{{ asset('storage/' . $doc->storage_path) }}"
                                alt="{{ $doc->original_filename }}"
                                class="rounded border"
                                style="max-height: 120px; max-width: 120px; object-fit: cover;"
                            >
                        </a>
                        <div class="small text-muted mt-1">{{ $doc->original_filename }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Addresses --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Addresses</strong>
        <a href="{{ route('addresses.create', $member) }}" class="btn btn-sm btn-outline-primary">+ Add Address</a>
    </div>
    <div class="card-body">
        @if ($addresses->isEmpty())
            <p class="text-muted mb-0">No addresses on file.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Address</th>
                            <th>City</th>
                            <th>Country</th>
                            <th>Proof</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($addresses as $address)
                            <tr>
                                <td>{{ $address->addressType->name ?? '—' }}</td>
                                <td>
                                    {{ $address->address_line_1 }}
                                    @if ($address->address_line_2)
                                        <br><small class="text-muted">{{ $address->address_line_2 }}</small>
                                    @endif
                                </td>
                                <td>{{ $address->city }}</td>
                                <td>{{ $address->country }}</td>
                                <td>
                                    @php $proofDoc = $address->documents->first(); @endphp
                                    @if ($proofDoc)
                                        <a href="{{ asset('storage/' . $proofDoc->storage_path) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                            View
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('addresses.edit', [$member, $address]) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        <form method="POST" action="{{ route('addresses.destroy', [$member, $address]) }}" onsubmit="return confirm('Delete this address?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Referral Tree --}}
<div class="card mb-4">
    <div class="card-header"><strong>Referral Tree</strong></div>
    <div class="card-body">
        @include('partials._referral_tree', ['nodes' => $referralTree])
    </div>
</div>
@endsection
