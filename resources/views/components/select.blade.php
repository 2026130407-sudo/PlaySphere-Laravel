{{-- A list to choose from. $options: value => text. $empty: text of the choice without a value --}}
@props(['name', 'label', 'options', 'value' => '', 'empty' => null, 'filter' => false])
<div class="{{ $filter ? '' : 'mb-3' }}">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <select {{ $attributes->merge(['class' => 'form-select'.(! $filter && $errors->has($name) ? ' is-invalid' : '')]) }} id="{{ $name }}" name="{{ $name }}" @if (! $filter && $errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
        @if ($empty !== null)<option value="">{{ $empty }}</option>@endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) ($filter ? $value : old($name, $value)) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if (! $filter) @error($name)<div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>@enderror @endif
</div>
