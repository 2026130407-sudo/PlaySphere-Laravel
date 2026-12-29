@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main', 'social']])
@section('title', 'Almost there')
@section('description', 'Choose how to go on after signing in with Google, Facebook or Apple.')

@php($name = $who->provider->label())
@section('content')
<header class="page"><div class="wrap"><h1 class="grad">Almost there</h1><p class="muted">{{ $name }} has confirmed who you are{{ $who->email ? " ($who->email)" : '' }}.</p></div></header>
<section class="authsec"><div class="wrap">
@if ($canCreate)
<form class="card authcard" id="newForm" method="POST" action="{{ route('social.register') }}" data-once="Creating your account…">
@csrf
<h2>New to PlaySphere?</h2>
<label for="f-username">Username</label><input id="f-username" name="username" type="text" maxlength="16" value="{{ $suggestion }}" autocomplete="username" autocapitalize="none" spellcheck="false" required aria-describedby="h-username e-username" @error('username') aria-invalid="true" @enderror><p class="hint" id="h-username">Our suggestion; you can change it. 3 to 16 letters, numbers, dots, dashes or underscores. Other players can see it.</p><p class="ferr" id="e-username" role="alert">@error('username'){{ $message }}@enderror</p>
<label for="f-name">Full name (optional)</label><input id="f-name" name="name" type="text" maxlength="60" value="{{ old('name', $who->name) }}" autocomplete="name" aria-describedby="h-name e-name"><p class="hint" id="h-name">Only you can see it.</p><p class="ferr" id="e-name" role="alert">@error('name'){{ $message }}@enderror</p>
@unless ($who->emailVerified)<p class="hint" style="margin-top:12px">{{ $who->email ? "$name does not say whether your email address is confirmed, so it is not used for your account." : "$name did not share an email address. You do not need one here." }} You log in with {{ $name }}. In Settings you can also set a password and log in with your username.</p>@endunless
<button class="btn" type="submit" style="margin-top:16px">Create account</button>
<p class="hint">PlaySphere stores your username, your progress, and from {{ $name }} your account number there, your name and your email address if you shared them. It never sees your {{ $name }} password and cannot use your {{ $name }} account.</p>
</form>
@endif
<form class="card authcard" id="linkForm" method="POST" action="{{ route('social.link') }}" data-once="Logging in…">
@csrf
<h2>{{ $canCreate ? 'Already have an account?' : 'You already have an account' }}</h2>
<p>@if ($sameEmail)<b>There is a PlaySphere account with this email address.</b> @endif Log in once with your PlaySphere password. Then {{ $name }} is connected, and next time you can use it directly. Your XP, points and saved games stay as they are.</p>
<label for="f-login">Username or email</label><input id="f-login" name="login" type="text" maxlength="190" value="{{ old('login', $sameEmail ? $who->email : '') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required aria-describedby="e-login" @error('login') aria-invalid="true" @enderror><p class="ferr" id="e-login" role="alert">@error('login'){{ $message }}@enderror</p>
<label for="f-password">PlaySphere password</label><input id="f-password" name="password" type="password" maxlength="200" autocomplete="current-password" required>
<button class="btn" type="submit" style="margin-top:16px">Log in and connect {{ $name }}</button>
<p class="hint">No password, because you use another provider? Stop here, log in with that one, and connect {{ $name }} in Settings, Account &amp; Data. <a class="grad" href="{{ route('password.request') }}">Forgot your password?</a></p>
</form>
<form class="authstop" method="POST" action="{{ route('social.cancel') }}">@csrf<button class="btn o s" type="submit">Stop, I do not want to continue</button></form>
</div></section>
@endsection
