@extends('admin.layouts.app')
@section('title', 'Articles')

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    @can('create', App\Models\Article::class)
        <a class="btn btn-primary" href="{{ route('admin.articles.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New article</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.articles.bin') }}"><i class="bi bi-trash me-1" aria-hidden="true"></i>Bin</a>
    @endcan
</div>

<form class="card card-body mb-3" method="GET" action="{{ route('admin.articles.index') }}" role="search" aria-label="Search and filter articles">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-xl-3">
            <label class="form-label" for="search">Title or introduction</label>
            <input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}">
        </div>
        <div class="col-sm-6 col-lg-4 col-xl">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-4 col-xl">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-4 col-xl">
            <label class="form-label" for="author">Author</label>
            <select class="form-select" id="author" name="author">
                <option value="">All authors</option>
                @foreach ($authors as $author)
                    <option value="{{ $author->id }}" @selected($filters['author'] === (string) $author->id)>{{ $author->name }}</option>
                @endforeach
                <option value="none" @selected($filters['author'] === 'none')>No author</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Search</button>
            @if ($active)
                <a class="btn btn-outline-secondary" href="{{ route('admin.articles.index') }}">Clear</a>
            @endif
        </div>
    </div>
</form>

<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
<p class="text-secondary mb-0" role="status">
    {{ $articles->total() }} {{ Str::plural('article', $articles->total()) }} {{ $active ? 'found' : 'in total' }}
</p>
{{-- the PDF gets the same filters and contains every page of the result --}}
<a class="btn btn-outline-primary" href="{{ route('admin.articles.pdf', $active) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Export list to PDF<span class="visually-hidden"> (opens in a new tab)</span></a>
</div>

@if ($articles->isEmpty())
    <div class="card card-body text-center py-5">
        <p class="mb-0">{{ $active ? 'No article matches your search. Try fewer filters.' : 'There are no articles yet.' }}</p>
    </div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th class="d-none d-xl-table-cell" scope="col">Category</th>
                    <th class="d-none d-xl-table-cell" scope="col">Author</th>
                    <th class="d-none d-md-table-cell" scope="col">Status</th>
                    <th class="d-none d-md-table-cell" scope="col">Last edited</th>
                    <th class="text-end" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($articles as $article)
                    <tr>
                        <td class="text-break">
                            <a class="fw-semibold" href="{{ route('admin.articles.show', $article) }}">{{ $article->title }}</a>
                            {{-- on small screens the hidden columns are shown below the title --}}
                            <div class="small text-secondary d-xl-none">{{ $article->category->name }} · {{ $article->author?->name ?? 'No author' }}</div>
                            <div class="small d-md-none mt-1"><x-status :status="$article->status" /> <x-date :value="$article->updated_at" /></div>
                        </td>
                        <td class="d-none d-xl-table-cell">{{ $article->category->name }}</td>
                        <td class="d-none d-xl-table-cell text-nowrap">{{ $article->author?->name ?? 'No author' }}</td>
                        <td class="d-none d-md-table-cell"><x-status :status="$article->status" /></td>
                        <td class="d-none d-md-table-cell"><x-date :value="$article->updated_at" /></td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                @can('update', $article)
                                    <a class="btn btn-outline-primary" href="{{ route('admin.articles.edit', $article) }}" aria-label="Edit {{ $article->title }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                @else
                                    <a class="btn btn-outline-primary" href="{{ route('admin.articles.show', $article) }}" aria-label="View {{ $article->title }}" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                @endcan
                                @can('delete', $article)
                                    <x-delete-article :article="$article" aria-label="Move {{ $article->title }} to the bin" title="Move to bin"><i class="bi bi-trash" aria-hidden="true"></i></x-delete-article>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $articles->links() }}
@endif
@endsection
