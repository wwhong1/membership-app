@extends('layouts.app')

@section('title', 'Promotions')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0">Promotions</h1>
    <a href="{{ route('promotions.create') }}" class="btn btn-primary">+ New Promotion</a>
</div>

@if ($promotions->isEmpty())
    <div class="alert alert-info">No promotions found. <a href="{{ route('promotions.create') }}">Create one now.</a></div>
@else
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle" id="promotions-table">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($promotions as $promotion)
                    <tr>
                        <td>{{ $promotion->id }}</td>
                        <td>{{ $promotion->name }}</td>
                        <td>{{ $promotion->start_date->format('Y-m-d') }}</td>
                        <td>{{ $promotion->end_date->format('Y-m-d') }}</td>
                        <td>
                            @if ($promotion->status === 'active')
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('promotions.edit', $promotion) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#promotions-table').DataTable({
            order: [[0, 'desc']],
            pageLength: 25,
        });
    });
</script>
@endpush
