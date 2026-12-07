<div class="topbar tymora-no-print">
    <div class="topbar-left">
        <a href="{{ route('admin') }}" class="logo" aria-label="Tymora DTR Home">
            <span class="tymora-brand">Tymora <em>DTR</em></span>
            <i class="tymora-brand-sm">T</i>
        </a>
    </div>

    <nav class="navbar-custom" aria-label="Top bar">
        <ul class="navbar-right d-flex list-inline float-right mb-0">
            <li class="dropdown notification-list">
                <a class="nav-link" href="#" data-tymora-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode">
                    <i class="fas fa-moon noti-icon" data-tymora-theme-icon></i>
                </a>
            </li>

            <li class="dropdown notification-list d-none d-md-block">
                <a class="nav-link" href="#" id="btn-fullscreen" aria-label="Toggle fullscreen" title="Toggle fullscreen">
                    <i class="fas fa-expand noti-icon"></i>
                </a>
            </li>

            <li class="dropdown notification-list">
                <div class="dropdown notification-list nav-pro-img">
                    <a class="dropdown-toggle nav-link arrow-none nav-user" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                        <img src="{{ asset('assets/images/profile-icon.png') }}" alt="Account avatar" class="rounded-circle mr-1">
                        <span class="d-none d-sm-inline">{{ optional(auth()->user())->name ?? 'Administrator' }}</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right profile-dropdown">
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#adminPasswordModal">
                            <i class="fas fa-key"></i> Change Password
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fas fa-sign-out-alt text-danger"></i> {{ __('Logout') }}
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                            @csrf
                        </form>
                    </div>
                </div>
            </li>
        </ul>

        <ul class="list-inline menu-left mb-0">
            <li class="float-left">
                <button type="button" class="button-menu-mobile open-left" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars"></i>
                </button>
            </li>
        </ul>
    </nav>
</div>

