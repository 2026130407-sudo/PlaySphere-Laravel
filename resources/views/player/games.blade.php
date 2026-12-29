@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main', 'games']])
@section('title', 'Game Library')
@section('description', 'PlaySphere Game Library: puzzle, arcade, sports and strategy games that earn XP and points.')

@section('content')
<div id="libview"><header class="page"><div class="wrap"><h1>Game <span class="grad">Library</span></h1><p class="muted">{{ app(App\Services\Player\Catalogue::class)->count() }} playable games. Finish a game's goal to earn XP and points: <b id="rewardInfo"></b></p></div></header>
<section><div class="wrap"><h2 class="vh">All games</h2><div class="libbar"><input id="libSearch" type="search" placeholder="Search games" aria-label="Search games"></div><div class="chips" id="libCats" role="group" aria-label="Filter by category"></div><p class="muted libcount" id="libCount" aria-live="polite"></p><div class="grid g3 libgrid" id="lib"></div></div></section></div>
<section id="player" aria-label="Game player"><div class="pbar"><button class="btn o s" id="pBack" type="button">&larr; <span class="lg">Game </span>Library</button><h1 id="pTitle"></h1><button class="btn o s" id="pReload" type="button">Restart<span class="lg"> game</span></button><button class="btn o s" id="pFull" type="button">Fullscreen</button><button class="btn o s" id="pHelp" type="button" aria-expanded="false" aria-controls="pInfo">Help</button></div><div class="pinfo" id="pInfo"></div><div class="pframe"><div class="pload" id="pLoad">Loading game&hellip;</div><iframe id="gframe" title="Game" allow="fullscreen; autoplay; gamepad; clipboard-write"></iframe></div></section>
@endsection
