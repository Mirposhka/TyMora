@php
    $authUser = auth()->user();
    $userName = optional($authUser)->name ?? 'Administrator';
    $userEmail = optional($authUser)->email ?? '';
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'A';
@endphp

<div class="topbar tymora-no-print">
    <div class="topbar-left">
        <a href="{{ route('admin') }}" class="logo tymora-logo-link" aria-label="Tymora DTR Home">
            <span class="tymora-brand">
                <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="" width="28" height="28" class="tymora-logo-mark">
                <span>Tymora <em>DTR</em></span>
            </span>
            <i class="tymora-brand-sm">
                <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="Tymora DTR" width="28" height="28">
            </i>
        </a>
    </div>

    <nav class="navbar-custom tymora-navbar" aria-label="Top navigation">
        <div class="tymora-nav-left">
            <button type="button" class="button-menu-mobile open-left tymora-icon-btn" aria-label="Toggle navigation menu" title="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="tymora-nav-right">
            <a href="{{ route('welcome') }}" class="tymora-icon-btn d-none d-sm-inline-flex" aria-label="Open Time Clock Kiosk" title="Employee Time Clock">
                <i class="fas fa-clock"></i>
            </a>

            <button type="button" class="tymora-icon-btn" data-tymora-theme-toggle aria-label="Toggle dark mode" title="Toggle theme">
                <i class="fas fa-moon" data-tymora-theme-icon></i>
            </button>

            <button type="button" class="tymora-icon-btn d-none d-md-inline-flex" id="btn-fullscreen" aria-label="Toggle fullscreen" title="Fullscreen">
                <i class="fas fa-expand"></i>
            </button>

            <div class="dropdown tymora-user-menu">
                <button type="button" class="tymora-user-trigger" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="tymora-avatar">{{ $userInitials }}</span>
                    <span class="tymora-user-name d-none d-sm-inline">{{ $userName }}</span>
                    <i class="fas fa-chevron-down tymora-user-caret d-none d-sm-inline"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-right tymora-dropdown">
                    <div class="tymora-dropdown-header">
                        <div class="font-weight-semibold text-dark">{{ $userName }}</div>
                        @if ($userEmail)
                            <div class="small text-muted">{{ $userEmail }}</div>
                        @endif
                    </div>
                    <div class="dropdown-divider my-1"></div>
                    <a class="dropdown-item" href="#" data-toggle="modal" data-target="#adminPasswordModal">
                        <i class="fas fa-key mr-2 text-muted"></i> Change Password
                    </a>
                    <div class="dropdown-divider my-1"></div>
                    <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="fas fa-sign-out-alt mr-2"></i> {{ __('Logout') }}
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </nav>
</div>


