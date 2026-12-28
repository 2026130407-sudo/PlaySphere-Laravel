@extends('admin.layouts.app')
@section('title', 'View category')

@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.categories.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to categories</a>
    <a class="btn btn-primary" href="{{ route('admin.categories.edit', $category) }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
</div>
<section class="card card-body mb-3 text-break">
    <h2 class="h4">{{ $category->name }}</h2>
    <p class="mb-0 text-secondary">Web name: {{ $category->slug }} · {{ $total }} {{ Str::plural('article', $total) }}{{ $deletedCount ? ", $deletedCount in the bin" : '' }}</p>
</section>
@if ($total > $articles->total())
    <p class="text-secondary">Drafts and submissions of other authors are counted but not listed.</p>
@endif
@if ($articles->isNotEmpty())
    <ul class="list-group mb-3">
        @foreach ($articles as $article)
            <li class="list-group-item d-flex flex-wrap gap-2 justify-content-between text-break">
                <a href="{{ route('admin.articles.show', $article) }}">{{ $article->title }}</a><x-status :status="$article->status" />
            </li>
        @endforeach
    </ul>
    {{ $articles->links() }}
@endif
@endsection
