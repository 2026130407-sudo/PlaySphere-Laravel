{{-- The sources of a saved article --}}
<section class="card card-body mb-3">
    <h2 class="h5">Sources ({{ $article->sources->count() }})</h2>
    @if ($article->sources->isEmpty())
        <p class="mb-0 text-secondary">No sources yet.</p>
    @else
        <ol class="mb-0 ps-3 text-break">
            @foreach ($article->sources as $source)
                <li class="mb-2"><a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->title }}<span class="visually-hidden"> (opens in a new tab)</span></a></li>
            @endforeach
        </ol>
    @endif
</section>
