@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main', 'auth', 'social']])
@section('title', 'Register')
@section('description', 'Create a free PlaySphere account to keep your XP, saved games, achievements and hero.')

@section('content')
<header class="page"><div class="wrap"><h1 class="grad">Create Your PlaySphere Account</h1><p class="muted">Free, and ready in a minute.</p></div></header>
<section class="authsec"><div class="wrap"><form class="card authcard" id="authForm" method="post" data-mode="register" novalidate>
@if (session('problem'))<p class="authmsg bad" id="socialMsg" role="alert">{{ session('problem') }}</p>@endif
<label for="f-username">Username</label><input id="f-username" name="username" type="text" maxlength="16" autocomplete="username" autocapitalize="none" spellcheck="false" required aria-describedby="h-username e-username"><p class="hint" id="h-username">3 to 16 letters, numbers, dots, dashes or underscores. Other players can see it.</p><p class="ferr" id="e-username" role="alert"></p>
<label for="f-email">Email</label><input id="f-email" name="email" type="email" maxlength="190" autocomplete="email" required aria-describedby="h-email e-email"><p class="hint" id="h-email">Only used to log in and to reset your password. It is never shown to other players.</p><p class="ferr" id="e-email" role="alert"></p>
<label for="f-password">Password</label><div class="pwbox"><input id="f-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="h-password e-password"><button type="button" class="eye" data-eye="password" aria-pressed="false" aria-label="Show or hide: Password">Show</button></div><p class="hint" id="h-password">At least 8 characters, with a letter and a number or symbol.</p><p class="ferr" id="e-password" role="alert"></p>
<label for="f-confirm">Repeat password</label><div class="pwbox"><input id="f-confirm" name="confirm" type="password" maxlength="72" autocomplete="new-password" required aria-describedby="e-confirm"><button type="button" class="eye" data-eye="confirm" aria-pressed="false" aria-label="Show or hide: Repeat password">Show</button></div><p class="ferr" id="e-confirm" role="alert"></p>
<p class="authmsg" id="authMsg" role="alert"></p>
<button class="btn" type="submit">Create account</button>
<p class="hint">PlaySphere stores your username, email, a protected form of your password and your progress. They are not sent to other services.</p>
@include('player.social-buttons', ['verb' => 'Sign up'])
@if (App\Enums\SocialProvider::Google->ready())<p class="hint">Google only tells PlaySphere who you are: an account number, your name and your email address. You choose your username in the next step.</p>@endif
<p class="muted">Already registered? <a class="grad" href="{{ route('login') }}" data-other>Login</a></p>
</form></div></section>
@endsection
