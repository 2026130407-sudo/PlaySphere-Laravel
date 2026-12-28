@props(['title', 'rows', 'empty', 'note' => null])
{{-- One series of columns: rows of ['label' => text, 'name' => text for screen readers, 'value' => number]. The number stands on every column. --}}
@php($most = max(1, max(array_column($rows, 'value') ?: [0])))
<section class="card card-body h-100">
    <h2 class="h5 mb-1">{{ $title }}</h2>
    @if ($note)<p class="small text-secondary mb-3">{{ $note }}</p>@endif
    @if (array_sum(array_column($rows, 'value')) === 0)
        <p class="text-secondary mb-0">{{ $empty }}</p>
    @else
        <ol class="columns" aria-label="{{ $title }}">
            @foreach ($rows as $row)
                <li title="{{ $row['name'] }}: {{ $row['value'] }}">
                    <span class="columns-value">{{ $row['value'] }}</span>
                    <span class="columns-bar" style="--share: {{ round($row['value'] / $most, 3) }}"></span>
                    <span class="columns-label"><span aria-hidden="true">{{ $row['label'] }}</span><span class="visually-hidden">{{ $row['name'] }}</span></span>
                </li>
            @endforeach
        </ol>
    @endif
</section>
