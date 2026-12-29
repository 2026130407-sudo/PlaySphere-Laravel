{{-- A text field with its label and error message. Passwords are never filled in again --}}
@props(['name', 'label', 'type' => 'text', 'value' => '', 'help' => null, 'required' => true])
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <input {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @required($required)
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($errors->has($name)) aria-invalid="true" @endif
        @if ($help || $errors->has($name)) aria-describedby="{{ trim(($help ? "$name-help " : '').($errors->has($name) ? "$name-error" : '')) }}" @endif>
    @if ($help)<div class="form-text" id="{{ $name }}-help">{{ $help }}</div>@endif
    @error($name)<div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>@enderror
</div>
