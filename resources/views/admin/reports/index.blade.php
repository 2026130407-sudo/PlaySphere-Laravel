@extends('admin.layouts.app')
@section('title', 'Article reports')

@section('content')
@php($active = $report->active())
<nav class="nav nav-pills status-tabs gap-1 mb-3" aria-label="Choose a report">
    @foreach (App\Enums\ReportType::cases() as $type)
        <a class="nav-link {{ $report->type === $type ? 'active' : '' }}" href="{{ route('admin.reports.index', ['report' => $type->value] + $active) }}" @if ($report->type === $type) aria-current="page" @endif>{{ $type->label() }}</a>
    @endforeach
</nav>

<form class="card card-body mb-3" method="GET" action="{{ route('admin.reports.index') }}" aria-label="Filter the report">
    <input type="hidden" name="report" value="{{ $report->type->value }}">
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-xl-auto">
            <label class="form-label" for="from">From</label>
            <input class="form-control" id="from" name="from" type="date" value="{{ $report->filters['from'] }}" aria-describedby="date-help">
        </div>
        <div class="col-sm-6 col-xl-auto">
            <label class="form-label" for="to">To</label>
            <input class="form-control" id="to" name="to" type="date" value="{{ $report->filters['to'] }}" aria-describedby="date-help">
        </div>
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="status">Current status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($report->filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($report->filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        @if ($authors)
            <div class="col-sm-6 col-xl">
                <label class="form-label" for="author">Author</label>
                <select class="form-select" id="author" name="author">
                    <option value="">All authors</option>
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" @selected($report->filters['author'] === (string) $author->id)>{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Filter</button>
            @if ($active)<a class="btn btn-outline-secondary" href="{{ route('admin.reports.index', ['report' => $report->type->value]) }}">Clear</a>@endif
        </div>
    </div>
    <div class="form-text" id="date-help">The dates are the days on which {{ $report->type->dateMeaning() }}.</div>
</form>

<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h2 class="h5 mb-1">{{ $report->type->label() }}</h2>
        <p class="text-secondary mb-0">{{ $report->scopeText() }}.@if ($steps) {{ $steps->total() }} {{ Str::plural('row', $steps->total()) }}.@endif</p>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('admin.reports.pdf', ['report' => $report->type->value] + $active) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Export report to PDF<span class="visually-hidden"> (opens in a new tab)</span></a>
</div>

@if ($rows->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $active ? 'Nothing matches these filters.' : 'There is nothing to report yet.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3 {{ $report->type === App\Enums\ReportType::Summary ? 'report-small' : '' }}">
        <table class="table align-middle mb-0 {{ $report->type === App\Enums\ReportType::Summary ? '' : 'table-stack' }}">
            <thead><tr>@foreach ($report->columns() as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="{{ ! $steps && $loop->last ? 'fw-semibold' : '' }}">
                        @foreach ($row as $i => $cell)
                            <td class="text-break" @if ($i) data-label="{{ $report->columns()[$i] }}" @endif>
                                @if ($cell instanceof App\Enums\ArticleStatus)<x-status :status="$cell" />
                                @elseif ($cell instanceof App\Models\Article)<a href="{{ route('admin.articles.show', $cell) }}">{{ $cell->title }}</a>
                                @elseif ($cell instanceof DateTimeInterface)<x-date :value="$cell" />
                                @else{{ $cell }}@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($steps){{ $steps->links() }}@endif
@endif
@endsection
