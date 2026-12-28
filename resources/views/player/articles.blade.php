@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main']])
@section('title', 'Wellness articles')
@section('description', 'Short PlaySphere articles about stress, sleep, relaxation, mindfulness and healthy gaming.')

@section('content')
<header class="page"><div class="wrap"><p class="crumb"><a class="btn o s" href="{{ route('community') }}#articles">&larr; Back to Community</a></p><h1>Wellness articles</h1><p class="muted">{{ $missing ? 'We could not find that article. Here are all the articles we have.' : 'Short reads about rest, play and balance.' }}</p></div></header>
<section class="gsec"><div class="wrap"><div class="grid g3">
@forelse ($articles as $article)<x-article-card :article="$article" />@empty<p class="muted">There are no articles yet.</p>@endforelse
</div></div></section>
@endsection
