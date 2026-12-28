@extends('admin.pdf.layout')
@section('title', $article->title)
@section('style')
        body { font-size: 11px; line-height: 1.38; }
        .details { margin: 8px 0 12px; border: 1px solid #cfc3e8; table-layout: fixed; }
        .details td { padding: 2px 9px 3px; line-height: 1.3; border-bottom: 1px solid #e6def5; }
        .details .name { width: 24%; font-weight: bold; background: #f3effb; }
        .intro { font-size: 12.5px; color: #4a4075; margin-bottom: 8px; line-height: 1.4; }
        ul, ol { margin: 0 0 8px; padding-left: 20px; }
        li { margin-bottom: 3px; }
        .tips { background: #f3effb; border-left: 4px solid #7e22ce; padding: 8px 12px; margin: 8px 0 12px; }
        .tips p { margin: 3px 0 0; }
        .sources li { margin-bottom: 5px; line-height: 1.35; padding-right: 14px; }
        .sources a { font-size: 9px; }
@endsection

@section('content')
<h1>{{ $article->title }}</h1>
<table class="details">
    <tr><td class="name">Category</td><td>{{ $article->category->name }}</td></tr>
    <tr><td class="name">Author</td><td>{{ $article->author?->name ?? 'No author' }}</td></tr>
    <tr><td class="name">Status</td><td>{{ $article->status->label() }}</td></tr>
    @if ($article->published_at)
        <tr><td class="name">First published</td><td><x-date :value="$article->published_at" :time="false" /></td></tr>
    @endif
    <tr><td class="name">Last edited</td><td><x-date :value="$article->updated_at" /></td></tr>
    <tr><td class="name">PDF generated</td><td>{{ $generatedAt->format('j M Y, H:i') }}</td></tr>
</table>

<p class="intro">{{ $article->intro }}</p>

@foreach ($article->body as $block)
    @switch($block['type'])
        @case('heading')
            <h2>{{ $block['items'][0] }}</h2>
            @break
        @case('list')
            <ul>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
            @break
        @case('tip')
            <div class="tips"><strong>{{ Str::plural('Tip', count($block['items'])) }}</strong>@foreach ($block['items'] as $item)<p>{{ $item }}</p>@endforeach</div>
            @break
        @default
            <p>{{ $block['items'][0] }}</p>
    @endswitch
@endforeach

<h2>Sources ({{ $article->sources->count() }})</h2>
@if ($article->sources->isEmpty())
    <p>No sources yet.</p>
@else
    <ol class="sources">
        @foreach ($article->sources as $source)
            <li>{{ $source->title }}<br><a href="{{ $source->url }}">{{ $source->url }}</a></li>
        @endforeach
    </ol>
@endif
@endsection
