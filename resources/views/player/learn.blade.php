@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'main', 'tutorials', 'learn']])
@section('title', 'Play & Learn')
@section('description', 'Play & Learn: simple guides, controls, tips and video tutorials for the PlaySphere games.')

@section('content')
<div id="tutList"><header class="page"><div class="wrap"><p class="mh">Learn. Explore. Play.</p><h1>Play <span class="grad">&amp; Learn</span></h1><p class="muted">Learn the game. Master the controls. Start playing. Each of our built-in games has a short guide, and many have a video.</p></div></header>
<section><div class="wrap"><h2 class="vh">All guides</h2><div class="libbar"><input id="tutSearch" type="search" placeholder="Search games" aria-label="Search games by name"><select id="tutLevel" aria-label="Filter by difficulty"><option value="">All difficulty levels</option></select><select id="tutState" aria-label="Filter by tutorial"><option value="">With and without video</option></select></div><div class="chips" id="tutCats" role="group" aria-label="Filter by category"></div><p class="muted libcount" id="tutCount" aria-live="polite"></p><div class="grid g3" id="tut"></div></div></section></div>
<div id="tutView" hidden></div>
@endsection
