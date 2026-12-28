@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main']])
@section('title', 'New password')
@section('description', 'Choose a new PlaySphere password.')

@section('content')
<header class="page"><div class="wrap"><h1 class="grad">New password</h1><p class="muted">Choose a new password for your account.</p></div></header>
<section class="authsec"><div class="wrap"><form class="card authcard" method="POST" action="{{ route('password.store') }}" novalidate>
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label for="f-email">Email</label><input id="f-email" name="email" type="email" maxlength="190" autocomplete="username" value="{{ old('email', $email) }}" required aria-describedby="e-email" @error('email') aria-invalid="true" @enderror><p class="ferr" id="e-email" role="alert">@error('email'){{ $message }}@enderror</p>
<label for="f-password">New password</label><input id="f-password" name="password" type="password" maxlength="72" autocomplete="new-password" required aria-describedby="h-password e-password" @error('password') aria-invalid="true" @enderror><p class="hint" id="h-password">At least 8 characters, with a letter and a number or symbol.</p><p class="ferr" id="e-password" role="alert">@error('password'){{ $message }}@enderror</p>
<label for="f-confirm">Repeat new password</label><input id="f-confirm" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" required aria-describedby="e-confirm" @error('password_confirmation') aria-invalid="true" @enderror><p class="ferr" id="e-confirm" role="alert">@error('password_confirmation'){{ $message }}@enderror</p>
<button class="btn" type="submit" style="margin-top:16px">Change password</button>
</form></div></section>
@endsection
