@extends('layouts.welcome')

@section('content')
<main class="tymora-welcome">
    <div class="tymora-welcome-card">
        <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="Tymora DTR" width="44" height="44" class="mb-2">
        <div class="tymora-welcome-brand">Tymora DTR</div>
        <h1 class="h5 text-white font-weight-semibold mb-0">Employee Time Clock</h1>

        <div class="tymora-clock" id="clock" aria-live="off">--:--:--</div>
        <div class="tymora-clock-date" id="clock-date">&nbsp;</div>

        @if (session('punch_success'))
            <div class="alert alert-success text-left py-2 px-3 small mb-3" role="status">
                <i class="fas fa-check-circle mr-1"></i> {{ session('punch_success') }}
            </div>
        @endif

        @if (session('punch_error'))
            <div class="alert alert-danger text-left py-2 px-3 small mb-3" role="alert">
                <i class="fas fa-exclamation-circle mr-1"></i> {{ session('punch_error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger text-left py-2 px-3 small mb-3" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('punch.store') }}" class="tymora-kiosk-form text-left" data-loading-text="Recording...">
            @csrf
            <div class="form-group">
                <label for="kiosk_identifier" class="small text-light">Employee ID or Email</label>
                <input type="text" id="kiosk_identifier" name="identifier"
                       class="form-control tymora-kiosk-input"
                       value="{{ old('identifier') }}"
                       placeholder="e.g. 111 or name@company.com"
                       autocomplete="username" required autofocus>
            </div>

            <div class="form-group mb-3">
                <label for="kiosk_pin" class="small text-light">PIN Code</label>
                <input type="password" id="kiosk_pin" name="pin_code"
                       class="form-control tymora-kiosk-input"
                       inputmode="numeric" minlength="4" maxlength="32"
                       placeholder="Enter your PIN"
                       autocomplete="current-password" required>
            </div>

            <div class="row no-gutters tymora-kiosk-actions">
                <div class="col-6 pr-1">
                    <button type="submit" name="action" value="in" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt mr-1"></i> Time In
                    </button>
                </div>
                <div class="col-6 pl-1">
                    <button type="submit" name="action" value="out" class="btn btn-outline-light btn-block">
                        <i class="fas fa-sign-out-alt mr-1"></i> Time Out
                    </button>
                </div>
            </div>
        </form>

        <div class="tymora-welcome-footer mt-4 pt-3 d-flex justify-content-center flex-wrap">
            <a href="{{ route('portal.login') }}" class="tymora-admin-link mr-4">
                <i class="fas fa-id-badge mr-1"></i> Employee DTR Portal
            </a>
            @if (Route::has('login'))
                @auth
                    <a href="{{ route('admin') }}" class="tymora-admin-link">
                        <i class="fas fa-th-large mr-1"></i> Admin Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="tymora-admin-link">
                        <i class="fas fa-lock mr-1"></i> Admin Sign In
                    </a>
                @endauth
            @endif
        </div>
    </div>
</main>
@endsection



