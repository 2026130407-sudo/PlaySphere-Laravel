@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main']])
@section('title', $article->title)
@section('description', $article->intro)

@section('content')
@php($back = route('community').'#articles')
<header class="page"><div class="wrap awrap"><p class="crumb"><a class="btn o s" href="{{ $back }}">&larr; Back to Community</a></p><p><span class="tag">{{ $article->category->name }}</span></p><h1>{{ $article->title }}</h1>
<p class="muted ameta">{{ App\View\ArticlePage::minutes($article) }} min read. Published <time datetime="{{ $article->published_at->timezone(config('app.display_timezone'))->format('Y-m-d') }}">{{ $article->published_at->timezone(config('app.display_timezone'))->format('j F Y') }}</time> by PlaySphere.</p></div></header>
<section class="gsec"><div class="wrap awrap art"><img class="acover" src="{{ App\View\ArticlePage::picture($article) }}" alt="" width="640" height="360"><p class="lead">{{ $article->intro }}</p>
@foreach ($article->body as $block)
@switch($block['type'])
@case('heading')
<h2>{{ $block['items'][0] ?? '' }}</h2>
@break
@case('list')
<ul>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
@break
@case('tip')
<div class="card tips"><h2>Practical tips</h2><ul>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ul></div>
@break
@default
<p>{{ $block['items'][0] ?? '' }}</p>
@endswitch
@endforeach
<div class="card src"><h2>Sources and further reading</h2><ul>@foreach ($article->sources as $source)<li><a class="lnk" href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->title }}<span class="vh"> (new tab)</span></a></li>@endforeach</ul><p class="muted">This article gives general information in our own words. It is not medical advice.</p></div>
<p class="crumb"><a class="btn o s" href="{{ $back }}">&larr; Back to Community</a></p></div></section>
@if ($related->isNotEmpty())
<section class="gsec"><div class="wrap"><h2>Related articles</h2><div class="grid g3">@foreach ($related as $other)<x-article-card :article="$other" />@endforeach</div></div></section>
@endif
@endsection
