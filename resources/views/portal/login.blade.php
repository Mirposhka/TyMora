@extends('layouts.master-blank')

@section('title', 'Employee Portal — Tymora DTR')

@section('content')
<main class="tymora-auth-wrap">
    <div class="text-center mb-4">
        <a href="{{ route('welcome') }}" class="text-decoration-none d-inline-block">
            <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="Tymora DTR" width="44" height="44" class="mb-2">
            <h1 class="h4 font-weight-bold mb-1">Tymora <span style="color: var(--tymora-accent);">DTR</span></h1>
        </a>
        <p class="text-muted small mb-0">Employee Portal &mdash; Track your daily time record</p>
    </div>

    <div class="card mb-3">
        <div class="card-body p-4">
            @if (session('portal_success'))
                <div class="alert alert-success py-2 px-3 small" role="status">{{ session('portal_success') }}</div>
            @endif
            @if (session('portal_error'))
                <div class="alert alert-danger py-2 px-3 small" role="alert">{{ session('portal_error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 px-3 small" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('portal.authenticate') }}" data-loading-text="Signing in...">
                @csrf

                <div class="form-group">
                    <label for="portal_identifier">Employee ID or Email</label>
                    <input id="portal_identifier" type="text" class="form-control"
                           name="identifier" value="{{ old('identifier') }}"
                           placeholder="e.g. 111 or name@company.com"
                           autocomplete="username" required autofocus>
                </div>

                <div class="form-group mb-4">
                    <label for="portal_pin">PIN Code</label>
                    <input id="portal_pin" type="password" class="form-control"
                           name="pin_code" inputmode="numeric" minlength="4" maxlength="32"
                           placeholder="Enter your PIN"
                           autocomplete="current-password" required>
                </div>

                <button class="btn btn-primary btn-block" type="submit">
                    <i class="fas fa-sign-in-alt mr-1"></i> View My DTR
                </button>
            </form>
        </div>
    </div>

    <div class="text-center small text-muted">
        <a href="{{ route('welcome') }}" class="mr-3"><i class="fas fa-clock mr-1"></i> Time Clock</a>
        <a href="{{ route('login') }}"><i class="fas fa-lock mr-1"></i> Admin Sign In</a>
    </div>
</main>
@endsection
