@extends('layouts.app')

@section('title', 'Members — ' . config('app.name', 'Membership App'))

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Members</h1>
    <a href="{{ route('members.register') }}" class="btn btn-primary">
        + Register Member
    </a>
</div>

{{-- Search Form --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('members.index') }}" id="search-form">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search-name" class="form-label">Name</label>
                    <input
                        type="text"
                        id="search-name"
                        name="name"
                        class="form-control"
                        placeholder="Search by name…"
                        value="{{ request('name') }}"
                    >
                </div>
                <div class="col-md-4">
                    <label for="search-email" class="form-label">Email</label>
                    <input
                        type="text"
                        id="search-email"
                        name="email"
                        class="form-control"
                        placeholder="Search by email…"
                        value="{{ request('email') }}"
                    >
                </div>
                <div class="col-md-4">
                    <label for="search-referral-code" class="form-label">Referral Code</label>
                    <input
                        type="text"
                        id="search-referral-code"
                        name="referral_code"
                        class="form-control"
                        placeholder="Search by referral code…"
                        value="{{ request('referral_code') }}"
                    >
                </div>
            </div>

            {{-- Advanced Search (collapsible) --}}
            @php
                $hasAdvancedFilters = request('status') || request('date_from') || request('date_to');
            @endphp
            <div class="mt-3">
                <a
                    class="text-decoration-none small"
                    data-bs-toggle="collapse"
                    href="#advanced-search"
                    role="button"
                    aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}"
                    aria-controls="advanced-search"
                >
                    &#9662; Advanced Search
                </a>
            </div>
            <div class="collapse {{ $hasAdvancedFilters ? 'show' : '' }}" id="advanced-search">
                <div class="row g-3 align-items-end mt-1">
                    <div class="col-md-4">
                        <label for="search-status" class="form-label">Status</label>
                        <select id="search-status" name="status" class="form-select">
                            <option value="">— All Statuses —</option>
                            @foreach (['pending', 'approved', 'rejected', 'terminated'] as $s)
                                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>
                                    {{ ucfirst($s) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="search-date-from" class="form-label">Registered From</label>
                        <input
                            type="date"
                            id="search-date-from"
                            name="date_from"
                            class="form-control"
                            value="{{ request('date_from') }}"
                        >
                    </div>
                    <div class="col-md-4">
                        <label for="search-date-to" class="form-label">Registered To</label>
                        <input
                            type="date"
                            id="search-date-to"
                            name="date_to"
                            class="form-control"
                            value="{{ request('date_to') }}"
                        >
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="{{ route('members.index') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

{{-- Toolbar: record count + Export CSV --}}
<div class="d-flex justify-content-between align-items-center mb-2">
    <span class="text-muted small">
        Showing {{ $members->firstItem() ?? 0 }}–{{ $members->lastItem() ?? 0 }}
        of {{ $members->total() }} member(s)
    </span>
    <a
        href="{{ route('members.export.csv', request()->only(['name', 'email', 'referral_code', 'status', 'date_from', 'date_to'])) }}"
        class="btn btn-outline-success btn-sm"
    >
        Export CSV
    </a>
</div>

{{-- Members Table --}}
@if ($members->isNotEmpty())
<div class="table-responsive">
    <table id="members-table" class="table table-bordered table-hover align-middle">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Referral Code</th>
                <th>Referrals</th>
                <th>Status</th>
                <th>Registered At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($members as $member)
                <tr>
                    <td>{{ $members->firstItem() + $loop->index }}</td>
                    <td>{{ $member->name }}</td>
                    <td>{{ $member->email }}</td>
                    <td>
                        <code>{{ $member->referral_code }}</code>
                    </td>
                    <td>
                        <span class="badge bg-dark">{{ $member->referrals_count }}</span>
                    </td>
                    <td>
                        @php
                            $badgeClass = match ($member->status) {
                                'approved'   => 'bg-success',
                                'rejected'   => 'bg-danger',
                                'terminated' => 'bg-secondary',
                                default      => 'bg-warning text-dark', // pending
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">
                            {{ ucfirst($member->status) }}
                        </span>
                    </td>
                    <td>{{ $member->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <a
                                href="{{ route('members.show', $member) }}"
                                class="btn btn-sm btn-outline-primary"
                            >View</a>
                            <a
                                href="{{ route('members.edit', $member) }}"
                                class="btn btn-sm btn-outline-secondary"
                            >Edit</a>
                            <form
                                method="POST"
                                action="{{ route('members.destroy', $member) }}"
                                onsubmit="return confirm('Are you sure you want to delete this member? This action cannot be undone.')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<div class="text-center text-muted py-4">
    No members found matching your search criteria.
</div>
@endif

{{-- Pagination --}}
<div class="d-flex justify-content-center mt-3">
    {{ $members->appends(request()->query())->links() }}
</div>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        @if ($members->isNotEmpty())
        $('#members-table').DataTable({
            paging:    false,
            searching: false,
            ordering:  true,
            info:      false,
        });
        @endif
    });
</script>
@endpush
