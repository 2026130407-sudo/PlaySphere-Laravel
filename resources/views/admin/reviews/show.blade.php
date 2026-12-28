@extends('admin.layouts.app')
@section('title', 'Review article')

@section('content')
<p><a href="{{ route('admin.reviews.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to the review queue</a></p>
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
                <dt>Submitted by</dt><dd>{{ $article->submitter?->name ?? 'Removed account' }}</dd>
                <dt>Submitted</dt><dd class="mb-0"><x-date :value="$article->submitted_at" /></dd>
            </dl>
        </section>
        @include('admin.articles.sources')
        @include('admin.articles.history')
    </div>
</div>

<section class="card card-body mt-3" aria-labelledby="decision">
    <h2 class="h5" id="decision">Your decision</h2>
    <div class="row g-4">
        <div class="col-lg-5">
            <h3 class="h6">Approve and publish</h3>
            @if ($missing)
                <p class="text-danger mb-0">This article cannot be approved. It still needs {{ implode(', ', $missing) }}. Please return it.</p>
            @else
                <p class="text-secondary">The text is correct and the sources support it. The article is published at once.</p>
                <form method="POST" action="{{ route('admin.reviews.approve', $article) }}">
                    @csrf
                    <input type="hidden" name="submission" value="{{ $submission }}">
                    <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Approve and publish</button>
                </form>
            @endif
        </div>
        <div class="col-lg-7">
            <h3 class="h6">Return for revision</h3>
            <form method="POST" action="{{ route('admin.reviews.return', $article) }}" novalidate>
                @csrf
                <input type="hidden" name="submission" value="{{ $submission }}">
                <label class="form-label" for="note">Comment for the author</label>
                <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="4" maxlength="2000" required @error('note') aria-invalid="true" aria-describedby="note-error" @enderror>{{ old('note') }}</textarea>
                @error('note')<div class="invalid-feedback" id="note-error">{{ $message }}</div>@enderror
                <button class="btn btn-outline-danger mt-3" type="submit"><i class="bi bi-arrow-return-left me-1" aria-hidden="true"></i>Return for revision</button>
            </form>
        </div>
    </div>
</section>
@endsection
