{{-- Buttons for Google, Facebook and Apple. $verb: "Continue" or "Sign up". A provider without settings is switched off and says so. --}}
@php($off = array_filter(App\Enums\SocialProvider::cases(), fn ($provider) => ! $provider->ready()))
@if (session('problem'))<p class="authmsg bad" id="socialMsg" role="alert">{{ session('problem') }}</p>@endif
<div class="socials">
@foreach (App\Enums\SocialProvider::cases() as $provider)
@if ($provider->ready())
<a class="soc {{ $provider->value }}" data-social href="{{ route('social.start', array_filter(['provider' => $provider, 'next' => is_string(request('next')) ? request('next') : null])) }}">@include('player.social-logo')<span>{{ $verb }} with {{ $provider->label() }}</span></a>
@else
<button class="soc {{ $provider->value }}" type="button" disabled aria-describedby="socialOff">@include('player.social-logo')<span>{{ $verb }} with {{ $provider->label() }}</span></button>
@endif
@endforeach
</div>
@if ($off)<p class="hint" id="socialOff">Not set up on this copy of PlaySphere yet: {{ implode(', ', array_map(fn ($provider) => $provider->label(), $off)) }}. You can always use your email and password.</p>@endif
