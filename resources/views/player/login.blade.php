@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main', 'auth', 'social']])
@section('title', 'Login')
@section('description', 'Log in to PlaySphere to continue with your XP, saved games, achievements and hero.')

@section('content')
<header class="page"><div class="wrap"><h1 class="grad">Welcome Back to PlaySphere</h1><p class="muted">Sign in to continue your wellness journey.</p></div></header>
<section class="authsec"><div class="wrap"><form class="card authcard" id="authForm" method="post" data-mode="login" novalidate>
@if (session('problem'))<p class="authmsg bad" id="socialMsg" role="alert">{{ session('problem') }}</p>@endif
<label for="f-login">Email address or username</label><input id="f-login" name="login" type="text" maxlength="190" autocomplete="username" autocapitalize="none" spellcheck="false" required aria-describedby="e-login"><p class="ferr" id="e-login" role="alert"></p>
<label for="f-password">Password</label><div class="pwbox"><input id="f-password" name="password" type="password" maxlength="200" autocomplete="current-password" required aria-describedby="e-password"><button type="button" class="eye" data-eye="password" aria-pressed="false" aria-label="Show or hide: Password">Show</button></div><p class="ferr" id="e-password" role="alert"></p>
<p class="forgot"><a class="grad" href="{{ route('password.request') }}">Forgot your password?</a></p>
<p class="authmsg{{ session('status') ? ' good' : '' }}" id="authMsg" role="alert">{{ session('status') }}</p>
<button class="btn" type="submit">Sign in</button>
@include('player.social-buttons', ['verb' => 'Continue'])
<p class="muted">New here? <a class="grad" href="{{ route('register') }}" data-other>Create an account</a>, or <a class="grad" href="{{ route('games') }}">play as a guest</a>.</p>
</form></div></section>
@endsection
