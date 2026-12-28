@extends('admin.layouts.app')
@section('title', 'My submissions')

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <nav class="nav nav-pills status-tabs gap-1" aria-label="Filter by status">
        <a class="nav-link {{ $status ? '' : 'active' }}" href="{{ route('admin.submissions.index') }}" @if (! $status) aria-current="page" @endif>All ({{ $counts->sum() }})</a>
        @foreach (App\Enums\ArticleStatus::cases() as $case)
            <a class="nav-link {{ $status === $case ? 'active' : '' }}" href="{{ route('admin.submissions.index', ['status' => $case->value]) }}" @if ($status === $case) aria-current="page" @endif>{{ $case->label() }} ({{ $counts->get($case->value, 0) }})</a>
        @endforeach
    </nav>
    <a class="btn btn-primary align-self-start" href="{{ route('admin.articles.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New article</a>
</div>

@if ($articles->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $status ? 'You have no articles with this status.' : 'You have not written an article yet.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table align-middle mb-0 table-stack">
            <thead>
                <tr>
                    <th scope="col">Article</th>
                    <th scope="col">Status</th>
                    <th scope="col">Submitted</th>
                    <th scope="col">Reviewed</th>
                    <th scope="col">Last updated</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($articles as $article)
                    <tr>
                        <td class="text-break">
                            <a class="fw-semibold" href="{{ route('admin.articles.show', $article) }}">{{ $article->title }}</a>
                            <div class="small text-secondary">{{ $article->category->name }}</div>
                            @if ($article->review_note)
                                <blockquote class="review-note mb-0 mt-2"><strong class="d-block small">{{ $article->status === App\Enums\ArticleStatus::Returned ? 'Please correct' : 'Last reviewer comment' }}</strong>{{ Str::limit($article->review_note, 220) }}</blockquote>
                            @endif
                        </td>
                        <td data-label="Status"><x-status :status="$article->status" /></td>
                        <td data-label="Submitted">@if ($article->submitted_at)<x-date :value="$article->submitted_at" />@else Not yet @endif</td>
                        <td data-label="Reviewed">@if ($article->reviewed_at)<x-date :value="$article->reviewed_at" />@else Not yet @endif</td>
                        <td data-label="Last updated"><x-date :value="$article->updated_at" /></td>
                        <td data-label="Actions">
                            <div class="d-flex flex-wrap gap-2">
                                @if ($article->status->isEditable())
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.edit', $article) }}" aria-label="Edit {{ $article->title }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
                                    <x-submit-article :article="$article" small />
                                @else
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.show', $article) }}" aria-label="View {{ $article->title }}"><i class="bi bi-eye me-1" aria-hidden="true"></i>View</a>
                                @endif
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
