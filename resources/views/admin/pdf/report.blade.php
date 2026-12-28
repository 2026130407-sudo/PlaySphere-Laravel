@extends('admin.pdf.layout')
@section('title', $report->type->label())
@section('style')
        .list { margin-top: 12px; {{ $report->isList() ? 'table-layout: fixed;' : '' }} }
        .list th { background: #1c1442; color: #ffffff; padding: 7px 8px; }
        .list td { padding: 6px 8px; border-bottom: 1px solid #cfc3e8; }
        .list tr { page-break-inside: avoid; }
        .list .even td { background: #f8f5fd; }
        .list .total td { font-weight: bold; border-top: 2px solid #1c1442; }
        .empty { margin-top: 16px; padding: 24px; border: 1px solid #cfc3e8; text-align: center; }
@endsection

@section('content')
<h1>{{ $report->type->label() }}</h1>
<p class="muted">
    Generated on {{ $generatedAt->format('j F Y, H:i') }}<br>
    Contents: {{ $report->scopeText() }}<br>
    @if ($filters)
        Filters: @foreach ($filters as $name => $value){{ $name }}: <strong>{{ $value }}</strong>{{ $loop->last ? '' : ' · ' }}@endforeach
        @if (isset($filters['From']) || isset($filters['To']))<br>The dates are the days on which {{ $report->type->dateMeaning() }}.@endif
    @else
        Filters: none
    @endif
    @if ($report->isList())<br>Number of rows: <strong>{{ $rows->count() }}</strong>@endif
</p>

@if ($rows->isEmpty())
    <div class="empty">{{ $filters ? 'Nothing matches these filters.' : 'There is nothing to report yet.' }}</div>
@else
    <table class="list">
        <thead><tr>@foreach ($report->columns() as $column)<th @if ($report->isList() && $loop->first) style="width: 32%" @endif>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr class="{{ ! $report->isList() && $loop->last ? 'total' : ($loop->even ? 'even' : '') }}">
                    @foreach ($row as $cell)
                        <td>@if ($cell instanceof App\Enums\ArticleStatus){{ $cell->label() }}@elseif ($cell instanceof App\Models\Article)<strong>{{ $cell->title }}</strong>@elseif ($cell instanceof DateTimeInterface)<x-date :value="$cell" />@else{{ $cell }}@endif</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection
