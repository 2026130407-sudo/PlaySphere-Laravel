@props(['value', 'time' => true])
@php($local = $value->timezone(config('app.display_timezone')))
<time class="text-nowrap" datetime="{{ $local->toIso8601String() }}">{{ $local->format($time ? 'j M Y, H:i' : 'j M Y') }}</time>
