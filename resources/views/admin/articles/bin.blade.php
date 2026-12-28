@extends('admin.layouts.app')
@section('title', 'Article bin')

@section('content')
<p><a href="{{ route('admin.articles.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to articles</a></p>
<p class="text-secondary">Articles here are not erased. A restored article gets back the status and sources it had.</p>

@if ($articles->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">The bin is empty.</p></div>
@else
    <ul class="list-group mb-3">
        @foreach ($articles as $article)
            <li class="list-group-item d-flex flex-wrap gap-2 align-items-center justify-content-between py-3">
                <div class="text-break">
                    <div class="fw-semibold">{{ $article->title }} <x-status :status="$article->status" /></div>
                    <div class="small text-secondary">{{ $article->category->name }} · {{ $article->author?->name ?? 'No author' }} · deleted <x-date :value="$article->deleted_at" /></div>
                </div>
                <form method="POST" action="{{ route('admin.articles.restore', $article) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-outline-primary" type="submit" aria-label="Restore {{ $article->title }}"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Restore</button>
                </form>
            </li>
        @endforeach
    </ul>
    {{ $articles->links() }}
@endif
@endsection
