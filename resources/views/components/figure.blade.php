@props(['label', 'value', 'href' => null, 'note' => null, 'icon' => null])
<div class="col">
    <div class="card card-body figure-card h-100 position-relative">
        <div class="d-flex justify-content-between gap-2"><div class="text-secondary">{{ $label }}</div>@if ($icon)<i class="bi bi-{{ $icon }} figure-icon" aria-hidden="true"></i>@endif</div>
        <div class="figure-value">{{ $value }}</div>
        @if ($note)<div class="small text-secondary">{{ $note }}</div>@endif
        @if ($href)<a class="small stretched-link mt-auto" href="{{ $href }}">View<span class="visually-hidden"> {{ $label }}</span></a>@endif
    </div>
</div>
