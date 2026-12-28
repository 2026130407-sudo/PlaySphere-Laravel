@extends('admin.layouts.app')
@section('title', 'View article')

@section('content')
@php($mayChange = auth()->user()->can('update', $article))
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.articles.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to articles</a>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.articles.show.pdf', $article) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Export to PDF<span class="visually-hidden"> (opens in a new tab)</span></a>
        @if ($article->status === App\Enums\ArticleStatus::Pending && auth()->user()->can('review', App\Models\Article::class))
            <a class="btn btn-primary" href="{{ route('admin.reviews.show', $article) }}"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Review article</a>
        @endif
        @if ($mayChange)
            <a class="btn {{ $article->status->isEditable() ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('admin.articles.edit', $article) }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
        @endif
        @if ($article->status->isEditable() && auth()->user()->can('submit', $article))
            <x-submit-article :article="$article" />
        @endif
        @if ($article->status === App\Enums\ArticleStatus::Published && auth()->user()->can('unpublish', $article))
            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#confirm" data-method="PATCH" data-action="{{ route('admin.articles.unpublish', $article) }}"
                data-title="Move this article back to draft?" data-text="“{{ $article->title }}” will not be published any more until it is submitted and approved again." data-button="Move to draft"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Move to draft</button>
        @endif
        @can('delete', $article)
            <x-delete-article :article="$article"><i class="bi bi-trash me-1" aria-hidden="true"></i>Move to bin</x-delete-article>
        @endcan
    </div>
</div>

@if ($showHistory && $article->status === App\Enums\ArticleStatus::Returned)
    <x-review-note :article="$article" />
@elseif ($article->status === App\Enums\ArticleStatus::Pending)
    <div class="alert alert-warning">This article is waiting for review. It cannot be changed until it has been reviewed.</div>
@endif

<div class="row g-3">
    <div class="col-xl-8">
        @include('admin.articles.content', ['title' => $article->title, 'intro' => $article->intro, 'body' => $article->body, 'picture' => App\View\ArticlePage::picture($article, admin: true)])
    </div>
    <div class="col-xl-4">
        <section class="card card-body mb-3">
            <h2 class="h5">Details</h2>
            <dl class="mb-0">
                <dt>Status</dt><dd><x-status :status="$article->status" /></dd>
                <dt>Category</dt><dd>{{ $article->category->name }}</dd>
                <dt>Author</dt><dd>{{ $article->author?->name ?? 'No author' }}</dd>
                @if ($article->published_at)
                    <dt>First published</dt><dd><x-date :value="$article->published_at" :time="false" /></dd>
                @endif
                <dt>Created</dt><dd><x-date :value="$article->created_at" /></dd>
                <dt>Last edited</dt><dd class="mb-0"><x-date :value="$article->updated_at" /></dd>
            </dl>
        </section>
        @include('admin.articles.sources')
        @if ($showHistory) @include('admin.articles.history') @endif
    </div>
</div>
@endsection
