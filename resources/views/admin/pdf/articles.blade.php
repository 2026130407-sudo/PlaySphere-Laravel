@extends('admin.pdf.layout')
@section('title', 'Wellness Article List')
@section('style')
        .list { table-layout: fixed; margin-top: 12px; }
        .list th { background: #1c1442; color: #ffffff; padding: 7px 8px; }
        .list td { padding: 6px 8px; border-bottom: 1px solid #cfc3e8; }
        .list tr { page-break-inside: avoid; }
        .list .even td { background: #f8f5fd; }
        .empty { margin-top: 16px; padding: 24px; border: 1px solid #cfc3e8; text-align: center; }
@endsection

@section('content')
<h1>Wellness Article List</h1>
<p class="muted">
    Generated on {{ $generatedAt->format('j F Y, H:i') }}<br>
    @if ($filters)
        Filters: @foreach ($filters as $name => $value){{ $name }}: <strong>{{ $value }}</strong>{{ $loop->last ? '' : ' · ' }}@endforeach
    @else
        Filters: none, all articles
    @endif
    <br>Number of articles: <strong>{{ $articles->count() }}</strong>
</p>

@if ($articles->isEmpty())
    <div class="empty">{{ $filters ? 'No article matches these filters.' : 'There are no articles yet.' }}</div>
@else
    <table class="list">
        <thead>
            <tr>
                <th style="width: 5%">No.</th>
                <th style="width: 37%">Title</th>
                <th style="width: 20%">Category</th>
                <th style="width: 15%">Author</th>
                <th style="width: 9%">Status</th>
                <th style="width: 14%">Last edited</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($articles as $article)
                <tr class="{{ $loop->even ? 'even' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td><strong>{{ $article->title }}</strong></td>
                    <td>{{ $article->category->name }}</td>
                    <td>{{ $article->author?->name ?? 'No author' }}</td>
                    <td>{{ $article->status->label() }}</td>
                    <td><x-date :value="$article->updated_at" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection
