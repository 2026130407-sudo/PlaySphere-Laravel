{{-- One source. $i is its number in the form, "__i__" in the template for new rows --}}
<fieldset class="border rounded p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <legend class="h6 mb-0 w-auto">Source {{ is_int($i) ? $i + 1 : '' }}</legend>
        <button class="btn btn-sm btn-outline-danger" type="button" aria-label="Remove source {{ is_int($i) ? $i + 1 : '' }}">Remove</button>
    </div>
    <div class="row g-3">
        @foreach (['title' => ['Title', 'text', 200], 'url' => ['Link', 'url', 500]] as $field => [$label, $type, $max])
            @php($message = $errors->first("sources.$i.$field"))
            <div class="col-md-6">
                <label class="form-label" for="source-{{ $i }}-{{ $field }}">{{ $label }}</label>
                <input class="form-control {{ $message ? 'is-invalid' : '' }}" id="source-{{ $i }}-{{ $field }}" name="sources[{{ $i }}][{{ $field }}]" type="{{ $type }}" maxlength="{{ $max }}" value="{{ $source[$field] ?? '' }}" @if ($type === 'url') placeholder="https://" @endif @if ($message) aria-invalid="true" aria-describedby="source-{{ $i }}-{{ $field }}-error" @endif>
                @if ($message)<div class="invalid-feedback" id="source-{{ $i }}-{{ $field }}-error">{{ $message }}</div>@endif
            </div>
        @endforeach
    </div>
</fieldset>
