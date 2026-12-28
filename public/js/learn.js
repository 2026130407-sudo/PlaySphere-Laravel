/* Play & Learn: the list of 24 guides, and one guide per game at learn.html?game=<id>.
   "Watched" and "guide finished" marks stay in this browser (key ps_learn_*). They never touch XP, points, saves or achievements.
   Nothing is loaded from YouTube until the visitor presses the play button of a video. */
(()=>{
 const me=(window.PS_BOOT||{}).user,KEY='ps_learn_'+(me?me.key:'guest'),YT='https://www.youtube-nocookie.com';
 let seen={};try{seen=JSON.parse(localStorage.getItem(KEY)||'{}')||{}}catch(e){}
 const save=()=>{try{localStorage.setItem(KEY,JSON.stringify(seen))}catch(e){}};
 const state=g=>{const v=TUTORIALS[g.id].v;return !v?'soon':v.ext?'ext':'yes'};
 const LABEL={yes:'Tutorial Available',soon:'Tutorial Coming Soon',ext:'External Video'},CLS={yes:'ok-t',soon:'demo',ext:''};
 const cover=g=>`<div class="cover" style="--h:${HUE[g.c]}"><img src="${PSB}assets/icons/${ICON[g.c]}.svg" alt=""><b>${esc(g.t)}</b></div>`;
 const tags=g=>`<span class="tag">${LEVELS[TUTORIALS[g.id].lv]}</span> <span class="tag ${CLS[state(g)]}">${LABEL[state(g)]}</span>${seen[g.id]?' <span class="tag ok-t">&#10003; Learned</span>':''}`;
 const g=gameById(new URLSearchParams(location.search).get('game'));

 /* ----- the library ----- */
 if(!g){
  let cat='All',q='';
  const cats=['All',...CATS.filter(c=>CATALOG.some(x=>x.c===c))],lv=$('#tutLevel'),av=$('#tutState');
  lv.insertAdjacentHTML('beforeend',LEVELS.map((l,i)=>`<option value="${i}">${l}</option>`).join(''));
  const n=s=>CATALOG.filter(x=>state(x)===s).length;
  av.insertAdjacentHTML('beforeend',['yes','ext','soon'].filter(n).map(s=>`<option value="${s}">${LABEL[s]} (${n(s)})</option>`).join(''));
  const draw=()=>{
   put('#tutCats',cats.map(c=>`<button class="chip${c===cat?' on':''}" data-cat="${c}" type="button" aria-pressed="${c===cat}">${c}</button>`).join(''));
   const list=CATALOG.filter(x=>(cat==='All'||x.c===cat)&&(!q||x.t.toLowerCase().includes(q))&&(lv.value===''||TUTORIALS[x.id].lv==lv.value)&&(av.value===''||state(x)===av.value));
   put('#tut',list.length?list.map(x=>`<article class="card gm">${cover(x)}<div class="in"><h3>${esc(x.t)}</h3><p>${tags(x)}</p><p class="muted">${esc(TUTORIALS[x.id].why)}</p><a class="btn s" href="${PSB}learn?game=${x.id}" aria-label="${state(x)==='yes'?'Watch tutorial':'Learn more'}: ${esc(x.t)}">${state(x)==='yes'?'Watch Tutorial':'Learn More'}</a></div></article>`).join(''):'<p class="muted">No guides match your search. Try another word or clear a filter.</p>');
   $('#tutCount').textContent=`${list.length} of ${CATALOG.length} games`;
  };
  $('#tutCats').addEventListener('click',e=>{const b=e.target.closest('[data-cat]');if(b){cat=b.dataset.cat;draw();$(`#tutCats [data-cat="${cat}"]`).focus()}});
  $('#tutSearch').addEventListener('input',e=>{q=e.target.value.trim().toLowerCase();draw()});
  lv.onchange=av.onchange=draw;
  addEventListener('pageshow',e=>{if(e.persisted){try{seen=JSON.parse(localStorage.getItem(KEY)||'{}')||{}}catch(x){}draw()}});
  draw();return;
 }

 /* ----- one guide ----- */
 const T=TUTORIALS[g.id],v=T.v,yt=v&&`https://www.youtube.com/watch?v=${v.id}`,play=`<a class="btn" href="${PSB}games?play=${g.id}">Play this game</a>`;
 const ol=(a,t='ul')=>`<${t} class="glist">${a.map(x=>`<li>${esc(x)}</li>`).join('')}</${t}>`;
 document.title=`How to play ${g.t} | PlaySphere`;
 $('#tutList').hidden=true;$('#tutView').hidden=false;
 const out=v?`<a href="${yt}" target="_blank" rel="noopener noreferrer">Open on YouTube<span class="vh"> (new tab)</span></a>`:'';
 const video=!v?`<div class="vbox none"><b>Tutorial Coming Soon</b><p class="muted">We have not found a good video for this game yet. The written guide on this page has everything you need to start.</p></div>`
  :v.ext?`<div class="vbox none"><b>External Video</b><p class="muted">This video cannot be shown inside PlaySphere.</p><a class="btn s" href="${yt}" target="_blank" rel="noopener noreferrer">Watch on YouTube</a></div>`
  :`<div class="vbox" id="vbox"><button class="vplay" id="vplay" type="button" style="--h:${HUE[g.c]}"><i aria-hidden="true">&#9654;</i><span>Play video tutorial</span></button></div>`;
 put('#tutView',`<header class="page"><div class="wrap"><p class="crumb"><a class="btn o s" href="${PSB}learn">&larr; All guides</a></p><h1>${esc(g.t)}</h1><p class="muted">${esc(T.d||g.d)}</p><p class="gtags"><span class="tag">${g.c}</span> ${tags(g)}</p></div></header>
<section class="gsec"><div class="wrap gview"><div class="gmain">${video}
${v?`<div class="vmeta"><h2 class="vt">${esc(v.t)}</h2><p class="muted">Video by ${esc(v.ch)} on YouTube. ${out}</p><p class="muted vnote">${esc(v.n)}</p>${v.ext?'':'<p class="muted vnote" id="vmsg" role="status">The video loads from YouTube when you press play.</p>'}</div>`:''}
<div class="card"><h2>How to play</h2>${ol(T.steps,'ol')}</div><div class="card"><h2>Tips</h2>${ol(T.tips)}</div></div>
<aside class="gside"><div class="card gm gplay">${cover(g)}<div class="in">${play}<button class="btn o s" id="done" type="button"></button><p class="muted">This mark is only for you. It gives no XP or points.</p></div></div>
<div class="card"><h2>Goal</h2><p>${esc(T.goal)}</p>${g.conn?`<p class="muted">For PlaySphere rewards: ${esc(g.goal)}.</p>`:'<p class="muted">This game gives no PlaySphere rewards.</p>'}</div>
<div class="card"><h2>Controls</h2><dl class="keys">${T.keys.map(k=>`<dt>${esc(k[0])}</dt><dd>${esc(k[1])}</dd>`).join('')}</dl></div>
<div class="card"><h2>Difficulty</h2><p><b>${LEVELS[T.lv]}</b></p><p class="muted">${esc(T.why)}</p></div></aside></div></section>`);
 const btn=$('#done'),mark=()=>{btn.textContent=seen[g.id]?'✓ Learned (undo)':'Mark as learned';btn.setAttribute('aria-pressed',!!seen[g.id])};
 btn.onclick=()=>{if(seen[g.id])delete seen[g.id];else seen[g.id]=1;save();mark();$('.gtags').innerHTML=`<span class="tag">${g.c}</span> ${tags(g)}`};mark();
 if(!$('#vplay'))return;
 $('#vplay').onclick=()=>{
  const msg=$('#vmsg'),fail=t=>{msg.innerHTML=`${t} ${out}`;msg.classList.add('bad')};
  if(!navigator.onLine)return fail('You seem to be offline, so the video cannot load.');
  const f=document.createElement('iframe');let ok=false;
  f.title=`Video tutorial: ${v.t}`;f.allow='autoplay; encrypted-media; fullscreen; picture-in-picture';f.referrerPolicy='strict-origin-when-cross-origin';
  f.setAttribute('sandbox','allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox');
  f.src=`${YT}/embed/${v.id}?autoplay=1&rel=0&playsinline=1&enablejsapi=1&origin=${encodeURIComponent(location.origin)}`;
  /* YouTube's player reports its own errors by message, so no YouTube script is needed on this page */
  addEventListener('message',e=>{if(e.origin!==YT||e.source!==f.contentWindow)return;let d;try{d=JSON.parse(e.data)}catch(x){return}ok=true;
   if(d.event==='onError')fail('This video cannot be played here right now.');
   else if(!msg.classList.contains('bad'))msg.textContent=''});
  f.onload=()=>f.contentWindow.postMessage(JSON.stringify({event:'listening',id:1,channel:'widget'}),YT);
  msg.textContent='Loading the video…';$('#vbox').replaceChildren(f);f.focus();
  setTimeout(()=>{if(!ok)fail('The video has not started. YouTube may be blocked on this network.')},12000);
 };
})();
