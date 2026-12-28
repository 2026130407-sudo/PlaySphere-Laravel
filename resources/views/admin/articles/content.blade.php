{{-- The picture and text of an article. $title, $intro, $body and, except in the preview, $picture --}}
<article class="card card-body p-lg-4 text-break">
    @isset($picture)<img class="article-picture mb-3" src="{{ $picture }}" alt="" width="640" height="360">@endisset
    <h2 class="h3">{{ $title }}</h2>
    <p class="lead">{{ $intro }}</p>
    @foreach ($body as $block)
        @switch($block['type'])
            @case('heading')
                <h3 class="h5 mt-3">{{ $block['items'][0] }}</h3>
                @break
            @case('list')
                <ul>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                @break
            @case('tip')
                <div class="article-tip mb-3">
                    <strong>{{ Str::plural('Tip', count($block['items'])) }}</strong>
                    @foreach ($block['items'] as $item)<p class="mb-0 mt-1">{{ $item }}</p>@endforeach
                </div>
                @break
            @default
                <p>{{ $block['items'][0] }}</p>
        @endswitch
    @endforeach
</article>
