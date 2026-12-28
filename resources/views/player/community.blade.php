@extends('player.layout', ['scripts' => ['account', 'avatar', 'catalog', 'demo', 'main']])
@section('title', 'Community')
@section('description', 'PlaySphere community: share a post, see the leaderboard and recent activity.')

@section('content')
<header class="page"><div class="wrap"><h1 class="grad">Community</h1><p class="muted">Talk strategy, share wins and watch the rankings move.</p></div></header><section><div class="wrap grid g2" style="grid-template-columns:1.4fr 1fr;align-items:start"><div><h2>Discussions</h2><div class="card post"><textarea id="newPost" aria-label="Write a post" maxlength="500" rows="2" placeholder="Share a relaxing milestone, hero style or mindfulness tip..."></textarea><button class="btn s" id="postBtn">Post to community (+30 XP)</button></div><div id="posts"></div></div><div><div class="card" style="margin-bottom:26px"><span class="tag">Every day</span><h3 style="margin:8px 0">Five daily challenges</h3><p class="muted">New challenges open every day. Finish them to earn XP. <a class="grad" href="{{ route('home') }}#challenges-s">See today's challenges</a></p></div><div id="leaderboard"><h2>Leaderboard</h2><p class="muted note">Players ranked by XP.</p><div class="chips" id="lbTabs"></div><div id="lbFull"></div></div><h2 class="mt">Recent activity</h2><div id="activity"></div><h2 class="mt">Trending topics <span class="tag demo">SAMPLE</span></h2><div class="chips"><span class="tag">#EveningWindDown</span><span class="tag">#HeroStyle</span><span class="tag">#14DayStreak</span><span class="tag">#PuzzleTime</span></div></div></div></section>
<section id="articles"><div class="wrap"><h2>Wellness articles</h2><div class="chips" id="artCats" role="group" aria-label="Filter articles by category"></div><div class="grid g3" id="artList">
@foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
</div></div></section>
<section><div class="wrap"><h2>Top players this week</h2><div class="grid g4" id="players"></div></div></section>
@endsection

@section('script')
<script>
/* category filter of the articles */
(()=>{const cards=[...document.querySelectorAll('#artList [data-category]')],cats=['All',...new Set(cards.map(c=>c.dataset.category))],box=$('#artCats');
const draw=c=>{box.innerHTML=cats.map((x,i)=>`<button class="chip${x===c?' on':''}" type="button" data-i="${i}" aria-pressed="${x===c}">${esc(x)}</button>`).join('');cards.forEach(a=>a.style.display=c==='All'||a.dataset.category===c?'':'none')};
box.addEventListener('click',e=>{const b=e.target.closest('.chip');if(b){draw(cats[b.dataset.i]);box.querySelector('.on').focus()}});draw('All')})()
</script>
@endsection
