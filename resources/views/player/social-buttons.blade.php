{{-- "Or", and the buttons below the normal form. $verb: "Continue" or "Sign up". Google is always shown, and switched off until it is set up; Facebook and Apple appear once they are set up. --}}
@php($google = App\Enums\SocialProvider::Google->ready())
<p class="orline"><span>Or</span></p>
<div class="socials">
@foreach (App\Enums\SocialProvider::cases() as $provider)
@if ($provider->ready())
<a class="soc {{ $provider->value }}" data-social href="{{ route('social.start', array_filter(['provider' => $provider, 'next' => is_string(request('next')) ? request('next') : null])) }}">@include('player.social-logo')<span>{{ $verb }} with {{ $provider->label() }}</span></a>
@elseif ($provider === App\Enums\SocialProvider::Google)
<button class="soc google" type="button" disabled aria-describedby="socialOff">@include('player.social-logo')<span>{{ $verb }} with Google</span></button>
@endif
@endforeach
</div>
@unless ($google)<p class="hint" id="socialOff">Sign-in with Google is not set up on this copy of PlaySphere yet. Please use your email and password.</p>@endunless
