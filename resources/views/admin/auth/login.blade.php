@extends('admin.layouts.base')
@section('title', 'Log in')

@section('page')
<main class="login">
    <x-theme-button class="login-theme" />
    <div class="card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <img src="{{ asset('images/logo.svg') }}" width="64" height="64" alt="">
                <p class="login-brand grad">PLAYSPHERE</p>
                <h1 class="h5 mb-1">Admin Login</h1>
                <p class="text-secondary mb-0">For administrators only</p>
            </div>
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190" autocomplete="username" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<div class="invalid-feedback" id="email-error" role="alert">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')<div class="invalid-feedback" id="password-error" role="alert">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                    <label class="form-check-label" for="remember">Keep me logged in on this computer</label>
                </div>
                <button class="btn btn-primary w-100" type="submit">Log in</button>
            </form>
        </div>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('home') }}"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to Main Website</a>
    <p class="text-secondary mb-0">Relax. Play. Recharge.</p>
</main>
@endsection
