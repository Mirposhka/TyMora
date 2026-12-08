@extends('layouts.master-blank')

@section('title', 'Sign In — Tymora DTR')

@section('content')
<main class="tymora-auth-wrap">
    <div class="text-center mb-4">
        <a href="{{ route('welcome') }}" class="text-decoration-none d-inline-block">
            <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="Tymora DTR" width="44" height="44" class="mb-2">
            <h1 class="h4 font-weight-bold mb-1">Tymora <span style="color: var(--tymora-accent);">DTR</span></h1>
        </a>
        <p class="text-muted small mb-0">Sign in to manage staff attendance and schedules</p>
    </div>

    <div class="card mb-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('login') }}" data-loading-text="Signing in...">
                @csrf

                <div class="form-group">
                    <label for="email">{{ __('Email Address') }}</label>
                    <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                           name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                    @error('email')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">{{ __('Password') }}</label>
                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                           name="password" required autocomplete="current-password">
                    @error('password')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>

                <div class="form-group d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember"
                               {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label text-muted" for="remember">
                            {{ __('Remember Me') }}
                        </label>
                    </div>
                </div>

                <button class="btn btn-primary btn-block" type="submit">Sign In</button>
            </form>
        </div>
    </div>

    <div class="text-center small text-muted mt-3">
        <a href="{{ route('portal.login') }}" class="mr-3"><i class="fas fa-id-badge mr-1"></i> Employee Portal</a>
        <a href="{{ route('welcome') }}"><i class="fas fa-clock mr-1"></i> Time Clock</a>
    </div>
</main>
@endsection



