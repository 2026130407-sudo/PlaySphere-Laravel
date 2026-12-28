@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main']])
@section('title', 'Forgot password')
@section('description', 'Ask for a link to choose a new PlaySphere password.')

@section('content')
<header class="page"><div class="wrap"><h1 class="grad">Forgot password</h1><p class="muted">We send you a link to choose a new one.</p></div></header>
<section class="authsec"><div class="wrap"><form class="card authcard" method="POST" action="{{ route('password.email') }}" novalidate>
@csrf
@if (session('status'))<p class="authmsg good" role="status">{{ session('status') }}</p>@endif
<label for="f-email">Email</label><input id="f-email" name="email" type="email" maxlength="190" autocomplete="email" value="{{ old('email') }}" required aria-describedby="e-email" @error('email') aria-invalid="true" @enderror><p class="ferr" id="e-email" role="alert">@error('email'){{ $message }}@enderror</p>
@unless ($delivers)<p class="hint" style="margin-top:12px">This copy of PlaySphere is not connected to an email service yet, so no email is delivered. The person who runs it finds the link in the file storage/logs/laravel.log.</p>@endunless
<button class="btn" type="submit" style="margin-top:16px">Send link</button>
<p class="muted">Remembered it? <a class="grad" href="{{ route('login') }}">Login</a></p>
</form></div></section>
@endsection
