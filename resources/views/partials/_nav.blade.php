<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">Membership App</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('members.index') ? 'active' : '' }}"
                       href="{{ route('members.index') }}">Members</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('members.register') ? 'active' : '' }}"
                       href="{{ route('members.register') }}">Register</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('rewards.index') ? 'active' : '' }}"
                       href="{{ route('rewards.index') }}">Rewards</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('promotions.index') ? 'active' : '' }}"
                       href="{{ route('promotions.index') }}">Promotions</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
