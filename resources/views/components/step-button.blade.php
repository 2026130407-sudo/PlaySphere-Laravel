{{-- A button that asks before it does something, see layouts/confirm.blade.php --}}
@props(['action', 'title', 'text', 'button', 'method' => 'PATCH', 'look' => 'outline-secondary'])
<button {{ $attributes->merge(['class' => 'btn btn-'.$look, 'type' => 'button']) }} data-bs-toggle="modal" data-bs-target="#confirm" data-method="{{ $method }}" data-action="{{ $action }}"
    data-title="{{ $title }}" data-text="{{ $text }}" data-button="{{ $button }}">{{ $slot }}</button>
