@if (!empty($nodes))
    <ul class="list-unstyled ps-3">
        @foreach ($nodes as $node)
            <li class="mb-1">
                <i class="bi bi-person-fill me-1"></i>
                <strong>{{ $node['name'] }}</strong>
                <span class="text-muted small">(Code: {{ $node['referral_code'] }})</span>

                @if (!empty($node['children']))
                    @include('partials._referral_tree', ['nodes' => $node['children']])
                @endif
            </li>
        @endforeach
    </ul>
@else
    <p class="text-muted fst-italic">No referrals yet.</p>
@endif
