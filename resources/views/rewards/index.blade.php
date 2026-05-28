@extends('layouts.app')

@section('title', 'Reward Report')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0">Reward Report</h1>

    <div class="d-flex gap-2">
        <a href="{{ route('rewards.export', array_merge($filters, ['format' => 'csv'])) }}"
           class="btn btn-sm btn-outline-success">
            &#8595; Export CSV
        </a>
        <a href="{{ route('rewards.export', array_merge($filters, ['format' => 'excel'])) }}"
           class="btn btn-sm btn-outline-primary">
            &#8595; Export Excel
        </a>
    </div>
</div>

{{-- Filter Form --}}
<div class="card mb-4">
    <div class="card-body">
        <form action="{{ route('rewards.index') }}" method="GET" id="filter-form">
            <div class="row g-3 align-items-end">

                {{-- Date From --}}
                <div class="col-md-3">
                    <label for="date_from" class="form-label">Date From</label>
                    <input
                        type="date"
                        id="date_from"
                        name="date_from"
                        class="form-control"
                        value="{{ $filters['date_from'] ?? '' }}"
                    >
                </div>

                {{-- Date To --}}
                <div class="col-md-3">
                    <label for="date_to" class="form-label">Date To</label>
                    <input
                        type="date"
                        id="date_to"
                        name="date_to"
                        class="form-control"
                        value="{{ $filters['date_to'] ?? '' }}"
                    >
                </div>

                {{-- Member --}}
                <div class="col-md-3">
                    <label for="member_id" class="form-label">Member</label>
                    <select id="member_id" name="member_id" class="form-select">
                        <option value="">— All Members —</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}"
                                {{ (isset($filters['member_id']) && $filters['member_id'] == $member->id) ? 'selected' : '' }}>
                                {{ $member->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Promotion --}}
                <div class="col-md-3">
                    <label for="promotion_id" class="form-label">Promotion</label>
                    <select id="promotion_id" name="promotion_id" class="form-select">
                        <option value="">— All Promotions —</option>
                        @foreach ($promotions as $promotion)
                            <option value="{{ $promotion->id }}"
                                {{ (isset($filters['promotion_id']) && $filters['promotion_id'] == $promotion->id) ? 'selected' : '' }}>
                                {{ $promotion->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('rewards.index') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

{{-- Results Table --}}
@if ($rewards->isEmpty())
    <div class="alert alert-info" role="alert">
        No reward records found.
    </div>
@else
    <div class="table-responsive">
        <table id="rewards-table" class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Member</th>
                    <th>Email</th>
                    <th>Referrals</th>
                    <th>Promotion Name</th>
                    <th>Tier</th>
                    <th>Reward Amount</th>
                    <th>Recorded Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rewards as $record)
                    <tr>
                        <td>{{ $record->member->name ?? '—' }}</td>
                        <td>{{ $record->member->email ?? '—' }}</td>
                        <td>
                            <span class="badge bg-dark">{{ $record->member->referrals_count ?? 0 }}</span>
                        </td>
                        <td>{{ $record->promotion->name ?? '—' }}</td>
                        <td>
                            @if ($record->rewardTier)
                                @if ($record->rewardTier->is_incremental)
                                    <span class="badge bg-info text-dark">Repeating #{{ $record->tier_increment_index }}</span>
                                    <br>
                                    <small class="text-muted">
                                        Every {{ $record->rewardTier->increment_step ?? 10 }} after {{ $record->rewardTier->referral_threshold }}
                                    </small>
                                @else
                                    <span class="badge bg-primary">One-time</span>
                                    <br>
                                    <small class="text-muted">
                                        At {{ $record->rewardTier->referral_threshold }} referrals
                                    </small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>${{ number_format($record->reward_amount, 2) }}</td>
                        <td>{{ $record->recorded_date instanceof \Carbon\Carbon ? $record->recorded_date->format('Y-m-d') : $record->recorded_date }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="d-flex justify-content-center mt-3">
        {{ $rewards->appends($filters)->links() }}
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if (!$rewards->isEmpty())
        $('#rewards-table').DataTable({
            paging:   false,
            info:     false,
            ordering: true,
            searching: false,
        });
        @endif
    });
</script>
@endpush
