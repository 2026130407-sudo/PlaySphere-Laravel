/* Game Library page: filters, search, in-page launcher and completion handling.
   Rewards come only from PS.completeGame(), fed by validated messages from arcade/ps-bridge.js.
   With an account the server gives every opened game a ticket and decides about the reward itself. */
(()=>{
 const lib=$('#lib'),fr=$('#gframe'),MIN_SECS=8,GAP_SECS=60,BUILD='20270102p'; // BUILD: change it whenever a game file changes, so browsers fetch the new copy
 let cat='All',q='',cur=null,loadedAt=0,seen=new Set(),loadId=0,ticket=null,ev=0;
 $('#rewardInfo').textContent=`+${GAME_XP} XP and +${GAME_PTS} PTS, once per game per day (max ${GAME_DAILY_CAP} rewarded games a day).`;

 /* ----- library ----- */
 const cats=['All',...CATS.filter(c=>CATALOG.some(g=>g.c===c)),'Multiplayer'],xpOf=g=>g.xp??GAME_XP,ptsOf=g=>g.pts??GAME_PTS;
 const match=g=>(cat==='All'||(cat==='Multiplayer'?!!g.mp:g.c===cat))&&(!q||(g.t+' '+g.c+' '+g.d+' '+(g.tags||'')+' '+(g.diff||'')).toLowerCase().includes(q));
 function renderLib(){
  put('#libCats',cats.map(c=>`<button class="chip${c===cat?' on':''}" data-cat="${esc(c)}" type="button">${esc(c)} (${CATALOG.filter(g=>c==='All'||(c==='Multiplayer'?g.mp:g.c===c)).length})</button>`).join(''));
  const list=CATALOG.filter(match);
  lib.innerHTML=list.length?list.map(gcard).join(''):'<p class="muted">No games match your search.</p>';
  $('#libCount').textContent=`${list.length} of ${CATALOG.length} games`;
  document.querySelectorAll('.reveal:not(.v)').forEach(e=>io.observe(e));
 }
 $('#libCats').addEventListener('click',e=>{const b=e.target.closest('[data-cat]');if(b){cat=b.dataset.cat;renderLib()}});
 $('#libSearch').addEventListener('input',e=>{q=e.target.value.trim().toLowerCase();renderLib()});

 /* ----- launcher ----- */
 const fit=()=>document.documentElement.style.setProperty('--navh',document.querySelector('nav').offsetHeight+'px');addEventListener('resize',fit);
 const help=on=>{$('#player').classList.toggle('help',on);$('#pHelp').setAttribute('aria-expanded',on)};
 $('#pHelp').onclick=()=>help(!$('#player').classList.contains('help'));
 function info(g){
  const t=[`<span><b>Goal:</b> ${esc(g.goal)}</span>`,`<span><b>Controls:</b> ${esc(g.how)}</span>`];
  if(g.diff)t.push(`<span><b>Difficulty:</b> ${esc(g.diff)}</span>`);if(g.full)t.push(`<span class="pfull"><b>About:</b> ${esc(g.full)}</span>`);
  const t2=PS.has(`game:${g.id}:${PS.today}`);
  t.push(g.conn?`<span><b>Reward:</b> ${t2?'already earned today':`+${xpOf(g)} XP, +${ptsOf(g)} PTS`}</span>`:g.src?'<span><b>Reward:</b> none. PlaySphere cannot check results of this game, so it gives no XP and no points.</span>':'<span><b>Reward:</b> this game is not connected to PlaySphere rewards yet (it has no reliable completion event).</span>');
  if(g.mp)t.push(`<span><b>Multiplayer:</b> ${esc(g.mp)}${/PeerJS|Firebase/.test(g.mp)?'. Online play needs that external service; if it cannot connect, use the solo/AI mode.':''}</span>`);
  if(g.cdn)t.push('<span><b>Note:</b> this game loads parts of itself from the internet.</span>');
  if(g.src==='external')t.push('<span><b>Note:</b> this game runs on another website. If it stays empty, that website does not allow it here or cannot be reached.</span>');
  if(g.pic)t.push(`<img class="ppic" src="${esc(g.pic)}" alt="Picture of ${esc(g.t)}" loading="lazy">`);
  $('#pInfo').innerHTML=t.join('');
 }
 /* replace() keeps the game out of the browser history, so Back and Forward move between PlaySphere pages */
 const show=u=>fr.contentWindow.location.replace(new URL(u,location.href).href);
 /* Uploaded and external games are not part of PlaySphere, so they get a closed frame of their own for every start. The server sends
    uploaded games with the same restrictions (App\Services\Games\GameFrame). Never add allow-same-origin for them: with their scripts
    they could then act as the player. What such a frame says is only used to show whether it started. */
 let xf=null,xOk=false;
 function noFrame(){if(xf)xf.remove();xf=null;xOk=false;fr.hidden=false}
 function loadOther(g){noFrame();ticket=null;const my=++loadId,say=t=>{$('#pLoad').classList.remove('off');$('#pLoad').textContent=t};say('Loading game…');fr.hidden=true;
  const f=document.createElement('iframe');f.className='xframe';f.title=g.frame||g.t;f.setAttribute('sandbox',g.src==='external'?'allow-scripts allow-same-origin':'allow-scripts');
  f.allow="autoplay; fullscreen 'none'; camera 'none'; microphone 'none'; geolocation 'none'; clipboard-read 'none'; clipboard-write 'none'";f.referrerPolicy='no-referrer';f.src=`${PSB}games/${g.id}/play?v=${my}`;
  f.onload=()=>{if(xf!==f)return;$('#pLoad').classList.add('off');f.focus()};xf=f;fr.after(f);
  if(PSA.on)PSA.openGame(g.id);else PS.played(g.id);
  if(g.src==='upload')setTimeout(()=>{if(xf===f&&!xOk)toast('This game has not started. Use Restart, or choose another game.')},15000);
 }
 addEventListener('message',e=>{const d=e.data;if(!xf||e.source!==xf.contentWindow||!d||d.psframe!==1)return;if(d.type==='error'&&!xOk)toast('This game reported a problem. If it does not work, choose another game.');xOk=true});
 function load(){if(cur.src)return loadOther(cur);noFrame();const g=cur,my=++loadId,url=`${PSB}arcade/${g.id}.html?embed=1&b=${BUILD}&v=${my}`;seen=new Set();ticket=null;ev=0;loadedAt=PS.now();
  $('#pLoad').classList.remove('off');$('#pLoad').textContent='Loading game…';
  if(!PSA.on){PS.played(g.id);return show(url)}
  show('about:blank');
  PSA.openGame(g.id).then(t=>{if(my!==loadId||cur!==g)return;ticket=t;if(!t&&g.conn)toast('PlaySphere could not be reached. You can play, but this round will not earn rewards. Use Restart to try again.');show(url)});
 }
 /* the keyboard goes to the game as soon as it opens; some games keep their play area in a frame of their own */
 const keys=()=>{let w=fr.contentWindow;try{for(let f;f=[...w.document.querySelectorAll('iframe')].find(x=>x.offsetWidth>200&&x.offsetHeight>200);){f.contentWindow.document;w=f.contentWindow}}catch(e){}w.focus()};
 function open(id,push){
  const g=gameById(id);if(!g)return;cur=g;
  document.body.classList.add('playing');fit();help(false);
  $('#pTitle').textContent=g.t;document.title=g.t+' | PlaySphere';info(g);
  load();
  if(push)history.pushState({play:id},'',PSB+'games?play='+id);
  window.scrollTo(0,0);
 }
 function close(push){
  const was=cur;cur=null;loadId++;ticket=null;noFrame();show('about:blank');if(PSA.on)PSA.stopGame();document.body.classList.remove('playing');document.title='Game Library | PlaySphere';
  if(document.fullscreenElement)document.exitFullscreen();
  if(push)history.pushState({},'',PSB+'games');
  if(was)lib.querySelector(`a[href*="play=${was.id}"]`)?.focus();
 }
 fr.addEventListener('load',()=>{
  if(!cur||fr.contentWindow.location.href==='about:blank')return;loadedAt=PS.now();seen=new Set();
  let ok=true;try{const d=fr.contentDocument;ok=!!(d&&d.body&&d.body.children.length)}catch(e){}
  if(ok){$('#pLoad').classList.add('off');keys();const my=loadId;setTimeout(()=>{if(my===loadId&&cur&&document.activeElement===fr)keys()},700)}else $('#pLoad').textContent='This game could not be loaded. Return to the library and try again.';
 });
 lib.addEventListener('click',e=>{const a=e.target.closest('a[href*="play="]');if(a&&plainClick(e)){e.preventDefault();e.stopPropagation();open(new URL(a.href).searchParams.get('play'),true)}},true);
 $('#pBack').onclick=()=>close(true);
 $('#pReload').onclick=()=>{if(cur)load()};
 $('#pFull').hidden=!document.fullscreenEnabled; // an iPhone has no fullscreen for pages; there the game already fills the screen
 $('#pFull').onclick=()=>{const p=document.getElementById('player');(document.fullscreenElement?document.exitFullscreen():p.requestFullscreen&&p.requestFullscreen())};
 addEventListener('popstate',()=>{const id=new URLSearchParams(location.search).get('play');if(id&&gameById(id))open(id,false);else close(false)});

 /* ----- completion events from the game frame ----- */
 const won=(g,r)=>toast(r==='reward'?`${g.t} complete! +${xpOf(g)} XP and +${ptsOf(g)} PTS`:r==='cap'?`${g.t} complete! Daily reward cap reached (${GAME_DAILY_CAP} games). It still counts as a completed game.`:`${g.t} complete! Today's reward for this game was already claimed.`,r==='reward'?'xp':'');
 const SAY={early:': that was too quick to count. Play a little longer to earn the reward.',soon:': your last completion was less than a minute ago, so this one is not counted.',implausible:': this result could not be confirmed, so it is not counted.',offline:': PlaySphere could not be reached, so this result was not counted.',expired:': this game was opened too long ago. Use Restart to earn rewards again.'};
 addEventListener('message',async e=>{
  const d=e.data,g=cur;
  if(!cur||!d||typeof d!=='object'||d.psgame!==1||d.type!=='complete')return;
  if(e.origin!==location.origin||e.source!==fr.contentWindow)return;      // only our own game frame
  if(d.game!==cur.id||!cur.conn)return;                                   // must be the game that is open and connected
  const key=loadId+':'+d.n;if(seen.has(key))return;seen.add(key);        // replayed message
  const secs=Math.round((PS.now()-loadedAt)/1000);if(secs<MIN_SECS)return toast('That was too quick to count. Play a little longer to earn the reward.');
  const score=Number.isFinite(+d.score)?Math.max(0,Math.min(1e9,+d.score)):0;
  if(PSA.on){
   const r=await PS.completeGame(g.id,{play:ticket,event:++ev,score});
   if(SAY[r])toast(`${g.t}${SAY[r]}`);else if(r!=='same'&&r!=='duplicate')won(g,r);
   if(cur===g)info(g);return}
  const last=[...PS.d.sessions].reverse().find(s=>s.game===cur.id);
  if(last&&PS.now()-last.ts<GAP_SECS*1000){if(PS.now()-last.ts>5e3)toast(`${cur.t}: your last completion was less than a minute ago, so this one is not counted.`);return} // within 5 s it is the same win sent twice
  won(cur,PS.completeGame(cur.id,{title:cur.t,score,secs,xp:cur.xp,pts:cur.pts}));
  info(cur);
 });

 renderLib();
 const want=new URLSearchParams(location.search).get('play');if(want){if(gameById(want))open(want,false);else toast('This game is not available right now. Choose another one.')}
})();
