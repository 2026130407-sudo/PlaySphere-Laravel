{{-- A larger text field with its label and error message --}}
@props(['name', 'label', 'value' => '', 'help' => null, 'required' => true])
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <textarea {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : ''), 'rows' => 3]) }} id="{{ $name }}" name="{{ $name }}" @required($required)
        @if ($errors->has($name)) aria-invalid="true" @endif
        @if ($help || $errors->has($name)) aria-describedby="{{ trim(($help ? "$name-help " : '').($errors->has($name) ? "$name-error" : '')) }}" @endif>{{ old($name, $value) }}</textarea>
    @if ($help)<div class="form-text" id="{{ $name }}-help">{{ $help }}</div>@endif
    @error($name)<div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>@enderror
</div>
