@extends('admin.layouts.app')
@section('title', 'Article review queue')

@section('content')
<form class="card card-body mb-3" method="GET" action="{{ route('admin.reviews.index') }}" role="search" aria-label="Search and filter waiting articles">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-xl">
            <label class="form-label" for="search">Title or introduction</label>
            <input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}">
        </div>
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="submitter">Submitted by</label>
            <select class="form-select" id="submitter" name="submitter">
                <option value="">Everyone</option>
                @foreach ($submitters as $submitter)
                    <option value="{{ $submitter->id }}" @selected($filters['submitter'] === (string) $submitter->id)>{{ $submitter->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Search</button>
            @if ($active)<a class="btn btn-outline-secondary" href="{{ route('admin.reviews.index') }}">Clear</a>@endif
        </div>
    </div>
</form>

<p class="text-secondary" role="status">{{ $articles->total() }} {{ Str::plural('article', $articles->total()) }} {{ $active ? 'found' : 'waiting for review' }}</p>

@if ($articles->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $active ? 'No waiting article matches your search.' : 'No articles are waiting for review.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table align-middle mb-0 table-stack">
            <thead>
                <tr><th scope="col">Article</th><th scope="col">Submitted by</th><th scope="col">Category</th><th scope="col">Submitted</th><th scope="col">Sources</th><th scope="col">Status</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
                @foreach ($articles as $article)
                    <tr>
                        <td class="text-break fw-semibold">{{ $article->title }}</td>
                        <td class="text-break" data-label="Submitted by">{{ $article->submitter?->name ?? 'Removed account' }}</td>
                        <td data-label="Category">{{ $article->category->name }}</td>
                        <td data-label="Submitted"><x-date :value="$article->submitted_at" /></td>
                        <td data-label="Sources">{{ $article->sources_count }}</td>
                        <td data-label="Status"><x-status :status="$article->status" /></td>
                        <td data-label="Action"><a class="btn btn-primary btn-sm text-nowrap" href="{{ route('admin.reviews.show', $article) }}" aria-label="Review article {{ $article->title }}">Review article</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $articles->links() }}
@endif
@endsection
