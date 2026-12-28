@props(['label', 'value', 'href' => null, 'note' => null])
<div class="col">
    <div class="card card-body h-100 position-relative">
        <div class="text-secondary">{{ $label }}</div>
        <div class="fs-2 fw-semibold lh-sm">{{ $value }}</div>
        @if ($note)<div class="small text-secondary">{{ $note }}</div>@endif
        @if ($href)<a class="small stretched-link mt-auto" href="{{ $href }}">View<span class="visually-hidden"> {{ $label }}</span></a>@endif
    </div>
</div>
