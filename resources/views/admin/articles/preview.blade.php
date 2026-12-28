@extends('admin.layouts.app')
@section('title', 'Preview')

@section('content')
<div class="alert alert-info">This is a preview of what is typed in the form. Nothing has been saved, and a newly chosen picture is not shown yet. Close this tab to go back to the form.</div>
<div class="row g-3">
    <div class="col-xl-8">
        @include('admin.articles.content', ['title' => $title ?: 'No title yet', 'intro' => $intro ?: 'No introduction yet.', 'body' => $body])
    </div>
    <div class="col-xl-4">
        <section class="card card-body">
            <h2 class="h5">Category</h2>
            <p>{{ $category ?? 'Not chosen yet' }}</p>
            <h2 class="h5">Sources ({{ count($sources) }})</h2>
            @if ($sources)
                {{-- the links are not checked yet, so they are shown as text --}}
                <ol class="mb-0 ps-3 text-break">@foreach ($sources as $source)<li class="mb-2">{{ $source['title'] }}<div class="small text-secondary">{{ $source['url'] }}</div></li>@endforeach</ol>
            @else
                <p class="mb-0 text-secondary">No sources yet.</p>
            @endif
        </section>
    </div>
</div>
@endsection
