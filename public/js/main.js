const A=id=>PlayAvatar.thumb(id),$=s=>document.querySelector(s),fmt=n=>(+n).toLocaleString('en-US');
/* only a plain left click changes the page here; Ctrl, Cmd, Shift, Alt and middle clicks stay with the browser */
const plainClick=e=>!e.defaultPrevented&&!e.button&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&!e.altKey;
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ls={get(k,d){try{const v=localStorage.getItem(k);return v===null?d:JSON.parse(v)}catch(e){return d}},set(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}},raw(k){try{return localStorage.getItem(k)}catch(e){return null}}};
/* ===== Reward rules (single source of truth) ===== */
const LEVEL_XP=1000;                    // Level = 1 + floor(totalXP / 1000)
const GAME_XP=150,GAME_PTS=75;          // reward per verified completion, once per game per day
const GAME_DAILY_CAP=6;                 // at most 6 rewarded game completions per day (anti-farming)
/* ===== Several open tabs: three-way merge (b = last shared copy, m = this tab, t = what is stored now) =====
   Keeps what every tab added, applies what each tab removed, and never stores the same id twice. */
const psMerge=(()=>{
 const same=(a,b)=>JSON.stringify(a)===JSON.stringify(b),obj=x=>!!x&&typeof x==='object'&&!Array.isArray(x);
 const WHOLE=/^(loadout|looks\.[^.]+)$/,KEEP=/^([^.]+|(set|goals|acts)\..+)$/,NEWEST_FIRST=/^(posts|mygoals)$/;
 const index=a=>{const n={},M=new Map();(a||[]).forEach(x=>{const k=obj(x)&&'id'in x?'id:'+x.id:JSON.stringify(x);n[k]=(n[k]||0)+1;M.set(k+'#'+n[k],x)});return M};
 function list(p,b,m,t){
  const B=index(Array.isArray(b)?b:[]),M=index(m),T=index(t),out=[],add=[];
  T.forEach((x,k)=>{if(B.has(k)&&!M.has(k))return;out.push(B.has(k)&&!same(B.get(k),M.get(k))?M.get(k):x)});
  M.forEach((x,k)=>{if(!B.has(k)&&!T.has(k))add.push(x)});
  if(!add.length)return out;
  if(NEWEST_FIRST.test(p))return add.concat(out);
  const all=out.concat(add);return all.every(x=>obj(x)&&Number.isFinite(x.ts))?all.sort((x,y)=>x.ts-y.ts):all;
 }
 return function merge(p,b,m,t){
  if(t===undefined)return m===undefined?undefined:KEEP.test(p)||!same(b,m)?m:undefined;
  if(m===undefined)return b===undefined?t:undefined;
  if(WHOLE.test(p))return same(b,m)?t:m;
  if(Array.isArray(m))return Array.isArray(t)?list(p,b,m,t):m;
  if(obj(m)){if(!obj(t))return m;const o={};new Set([...Object.keys(t),...Object.keys(m)]).forEach(k=>{const v=merge(p?p+'.'+k:k,obj(b)?b[k]:undefined,m[k],t[k]);if(v!==undefined)o[k]=v});return o}
  return same(b,m)?t:m;
 };
})();
/* ===== State: everything is derived from these records ===== */
/* a damaged field (wrong type) falls back to its empty default, and damaged entries in a list are skipped; everything else is kept */
const psOk=(()=>{const o=x=>!!x&&typeof x==='object',s=(x,...k)=>o(x)&&k.every(i=>typeof x[i]==='string'),n=(x,...k)=>k.every(i=>Number.isFinite(x[i]));return{ledger:x=>s(x,'id','label','day')&&n(x,'xp','pts','ts'),sessions:x=>s(x,'game','day')&&n(x,'ts'),moods:x=>s(x,'mood','day')&&n(x,'score','ts'),plays:x=>s(x,'game')&&n(x,'ts'),posts:x=>s(x,'t')&&n(x,'id','ts'),log:x=>s(x,'t','label')&&n(x,'ts'),mygoals:x=>s(x,'txt')&&n(x,'id','tgt','cur')}})();
const psLoad=(def,got)=>{const kind=x=>Array.isArray(x)?'list':x===null?'null':typeof x,o=Object.assign({},def);if(kind(got)!=='object')return o;for(const k in got){if(def[k]!==undefined&&def[k]!==null&&kind(def[k])!==kind(got[k]))continue;o[k]=kind(got[k])==='list'?got[k].filter(x=>x!==null&&x!==undefined&&(!psOk[k]||psOk[k](x))):got[k]}for(const k in def.acts)if(!Array.isArray(o.acts[k]))o.acts[k]=[];return o};
const PS_DEF=()=>({ledger:[],sessions:[],moods:[],acts:{hero:[],social:[]},hero:null,posts:[],liked:[],cm:{},rem:true,pub:true,log:[],achAt:{},mygoals:[],looks:{},bio:'',profile:{},since:0});
/* This is the guest version: everything lives in this browser. With an account, js/account.js replaces every method that gives or spends something by a request to the server. */
const PS={
 now:()=>Date.now(),
 day(t){const d=new Date(t);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')},
 get today(){return this.day(this.now())},
 raw:ls.raw('ps_state2'),base:null,
 d:psLoad(PS_DEF(),PSA.on?PSA.state:ls.get('ps_state2',{})),saveOk:true,
 /* replace the content with a fresh copy from the server; this.d stays the same object */
 load(s){const n=psNorm(psLoad(PS_DEF(),s));Object.keys(this.d).forEach(k=>delete this.d[k]);Object.assign(this.d,n)},
 /* take in what other tabs stored since this tab last looked; this.d stays the same object */
 sync(){const r=ls.raw('ps_state2');if(r===null||r===this.raw)return false;let t;try{t=JSON.parse(r)}catch(e){return false}if(!t||typeof t!=='object'||Array.isArray(t))return false;
  const o=psMerge('',this.base||{},this.d,t);Object.keys(this.d).forEach(k=>{if(!(k in o))delete this.d[k]});Object.assign(this.d,o);this.raw=r;this.base=JSON.parse(r);return true},
 save(){this.sync();ls.set('ps_state2',this.d);const s=JSON.stringify(this.d);this.saveOk=ls.raw('ps_state2')===s;if(this.saveOk){this.raw=s;this.base=JSON.parse(s)}else saveFailed();return this.saveOk},fire(){document.dispatchEvent(new Event('psupdate'))},
 has(id){return this.d.ledger.some(e=>e.id===id)},
 award(id,label,xp,pts){this.sync();if(this.has(id))return false;this.d.ledger.push({id,label,xp,pts:pts||0,day:this.today,ts:this.now()});this.save();this.fire();return true},
 spend(id,label,pts){this.sync();if(this.has(id)||this.pts<pts)return false;this.d.ledger.push({id,label,xp:0,pts:-pts,day:this.today,ts:this.now()});this.save();this.fire();return true},
 get xp(){return this.d.ledger.reduce((s,e)=>s+e.xp,0)},get pts(){return this.d.ledger.reduce((s,e)=>s+e.pts,0)},
 get lvl(){return 1+Math.floor(this.xp/LEVEL_XP)},get into(){return this.xp%LEVEL_XP},get games(){return this.d.sessions.length},
 get quests(){return this.d.ledger.filter(e=>e.id.startsWith('quest:')).length},get distinct(){return new Set(this.d.sessions.map(s=>s.game)).size},
 /* Verified completion. Returns 'reward' (XP/points granted), 'repeat' (already rewarded today) or 'cap' (daily cap reached).
    Every verified completion is recorded as a session (completed-games stat); only the first per game per day earns XP. */
 completeGame(id,m={}){this.sync();const k=`game:${id}:${this.today}`;let r='repeat';
  if(!this.has(k)){const n=this.d.ledger.filter(e=>e.day===this.today&&e.id.startsWith('game:')).length;
   if(n>=GAME_DAILY_CAP)r='cap';else{this.award(k,'Completed '+(m.title||id),m.xp??GAME_XP,m.pts??GAME_PTS);r='reward'}}
  this.d.sessions.push({game:id,day:this.today,ts:this.now(),score:m.score||0,secs:m.secs||0,r});this.save();this.fire();return r},
 /* A game was opened (statistic only: never rewarded). Re-opening the same game within 2 minutes is not counted again. */
 played(id){const p=this.d.plays=this.d.plays||[],l=p[p.length-1];if(l&&l.game===id&&this.now()-l.ts<12e4)return;p.push({game:id,day:this.today,ts:this.now()});if(p.length>500)p.splice(0,p.length-500);this.save();this.fire()},
 get opened(){return(this.d.plays||[]).length},
 logMood(mood,score){this.d.moods.push({day:this.today,mood,score,ts:this.now()});const first=this.award('mood:'+this.today,'Daily mood check-in',50,0);this.save();this.fire();return first},
 mark(k){if(!this.d.acts[k].includes(this.today)){this.d.acts[k].push(this.today);this.save()}},
 streak(){const s=new Set([...this.d.ledger.map(e=>e.day),...this.d.sessions.map(e=>e.day),...this.d.moods.map(e=>e.day),...this.d.acts.hero,...this.d.acts.social]);let n=0,t=this.now();if(!s.has(this.day(t)))t-=864e5;while(s.has(this.day(t))){n++;t-=864e5}return n},
 claimQuest(id){this.sync();const q=QUESTS.find(q=>q[0]===id);if(!q)return false;const p=q[4]();if(p[0]<p[1])return false;return this.award(`quest:${id}:${this.today}`,q[1],q[3],0)}
};
window.PlaySphere={completeGame:(id,m)=>PSA.on?false:PS.completeGame(id,m)}; // hook for integrated games
/* ===== Settings & goals live inside the same ps_state2 record ===== */
const SET_DEF={theme:'dark',notif:{daily:true,ach:true,xp:true,comm:true,well:true},priv:{mode:'public',activity:true,stats:true,lb:true,comm:true},sound:false,avatarVoice:true,realmAudio:false,realmQuality:'auto',reduce:false,remind:'09:00'},GOAL_DEF={relax:{on:true,t:3},quests:{on:true,t:5},streak:{on:true,t:3},mood:{on:true,t:7}};
const psNorm=d=>{const o=d.set||{};d.set={...SET_DEF,...o,notif:{...SET_DEF.notif,...o.notif},priv:{...SET_DEF.priv,...o.priv}};if(!o.notif&&d.rem===false)d.set.notif.daily=false;if(!o.priv&&d.pub===false)d.set.priv.lb=false;delete d.rem;delete d.pub;d.goals={...d.goals};for(const k in GOAL_DEF)d.goals[k]={...GOAL_DEF[k],...d.goals[k]};return d};
PS.base=JSON.parse(JSON.stringify(psNorm(PS.d)));
Object.assign(PS,{clearHistory(){this.sync();const d=this.d;d.sessions=[];d.moods=[];d.posts=[];d.liked=[];d.cm={};d.log=[];d.acts={hero:[],social:[]};const ok=this.save();this.fire();return ok},resetAll(){if(!this.clearHistory())return false;this.d.ledger=[];this.d.seen=[];this.d.achAt={};this.d.plays=[];this.d.avAnn=[];delete this.d.lvlSeen;this.d.reminded='';const ok=this.save();this.fire();return ok}});
if(PSA.on)PSA.attach(PS);
/* the theme is shared with the admin side through js/theme.js; the account or the guest record follows it */
function keepTheme(t){PS.d.set.theme=t;if(PSA.on){PS.save();PSTheme.sent(t,PSA.user.key)}}
function applyTheme(chosen){const s=PS.d.set;if(chosen){PSTheme.choose(s.theme);if(PSA.on)PSTheme.sent(s.theme,PSA.user.key)}else{const t=PSTheme.take(s.theme,PSA.on&&PSA.user.key);if(t!==s.theme)keepTheme(t);PSTheme.apply(t)}document.documentElement.dataset.motion=s.reduce?'reduce':''}
function themeIcon(){const b=document.getElementById('themeBtn');if(!b)return;const dk=document.documentElement.dataset.theme==='dark',a='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';b.innerHTML=dk?a+'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>':a+'<path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>';b.setAttribute('aria-label',dk?'Switch to light mode':'Switch to dark mode');b.title=dk?'Switch to light mode':'Switch to dark mode'}
applyTheme();themeIcon();
document.addEventListener('themeshown',e=>{if(e.detail!==PS.d.set.theme){keepTheme(e.detail);PS.fire()}themeIcon()});
function sfx(){if(!PS.d.set.sound)return;try{const c=sfx.c||(sfx.c=new(window.AudioContext||window.webkitAudioContext)()),o=c.createOscillator(),g=c.createGain();o.frequency.value=660;g.gain.setValueAtTime(.08,c.currentTime);g.gain.exponentialRampToValueAtTime(.0001,c.currentTime+.3);o.connect(g);g.connect(c.destination);o.start();o.stop(c.currentTime+.3)}catch(e){}}
const uname=()=>PSA.on?PSA.user.name:String(ls.get('ps_name','Voyager'));
function toast(m,k){if(k&&(PS.d.set.notif[k]===false||!PS.saveOk))return; // no good news about something that could not be saved
 const t=document.createElement('div');t.className='toast';t.textContent=m;t.style.bottom=24+document.querySelectorAll('.toast').length*58+'px';document.body.append(t);if(k==='xp'||k==='ach')sfx();setTimeout(()=>t.remove(),2800)}
/* small in-page dialog: with a field it resolves to the text, without one to true; null when cancelled */
function ask({title,text,field,ok,value='',max=200}){return new Promise(done=>{const D=document.createElement('dialog');D.className='ask';D.setAttribute('aria-labelledby','askT');D.innerHTML=`<form method="dialog"><h3 id="askT">${esc(title)}</h3>${text?`<p class="muted">${esc(text)}</p>`:''}${field?`<label class="muted" for="askIn">${esc(field)}</label><textarea id="askIn" rows="${max>200?6:3}" maxlength="${max}" required>${esc(value)}</textarea>`:''}<div class="gr"><button class="btn s" value="ok">${esc(ok)}</button><button class="btn o s" type="button" id="askNo">Cancel</button></div></form>`;
 document.body.append(D);const back=document.activeElement;/* finishes on the button itself: browsers may send 'close' up to a second later, and leaving the page in between would lose the answer */const end=ok=>{if(!D.isConnected)return;const v=ok?(field?D.querySelector('#askIn').value.trim().slice(0,max):true):null;D.remove();if(back&&back.isConnected)back.focus();done(v)};D.querySelector('#askNo').onclick=()=>end(false);D.querySelector('form').onsubmit=e=>{e.preventDefault();end(true)};D.addEventListener('cancel',e=>{e.preventDefault();end(false)});D.addEventListener('close',()=>end(false));D.showModal();if(!field)D.querySelector('#askNo').focus()})}
let saveWarned=0;
function saveFailed(){if(Date.now()-saveWarned<15e3||document.getElementById('saveWarn'))return;saveWarned=Date.now();const t=document.createElement('div');t.id='saveWarn';t.className='toast warn';t.setAttribute('role','alert');t.textContent='Your progress could not be saved. Browser storage is full or blocked, so new changes will be lost when you leave this page.';document.body.append(t);setTimeout(()=>t.remove(),9000)}
const todayS=(g)=>PS.d.sessions.filter(s=>s.day===PS.today&&g(s));
const QUESTS=[
 ['morning','Morning Serenity Check-In','Log your mood in the Daily Mood Sanctuary today.',100,()=>[PS.d.moods.some(m=>m.day===PS.today)?1:0,1]],
 ['game1','Victory Lap','Complete any game in the Game Library today (win, clear a level or hit its goal).',150,()=>[Math.min(1,todayS(()=>true).length),1]],
 ['variety','Variety Player','Complete 2 different games in the Game Library today.',200,()=>[Math.min(2,new Set(todayS(()=>true).map(s=>s.game)).size),2]],
 ['hero','Hero Style Quest','Pick or switch your hero avatar in your profile today.',120,()=>[PS.d.acts.hero.includes(PS.today)?1:0,1]],
 ['social','Community Encourager','Post, or like a fellow Voyager post, today.',90,()=>[PS.d.acts.social.includes(PS.today)?1:0,1]]];
const BADGES=[['Champion','Reach Level 5','trophy',()=>[PS.lvl,5]],['Game Master','Complete 10 games','star',()=>[PS.games,10]],['Guardian','Claim 5 daily quests','shield',()=>[PS.quests,5]],['Speed Demon','Earn 1,000 XP','bolt',()=>[PS.xp,1000]],['Team Player','Make a community post','users',()=>[PS.d.posts.length,1]],['Sharpshooter','Complete 3 different games','target',()=>[PS.distinct,3]]];
/* an achievement stays unlocked once earned (seen / achAt), also after "Clear activity history"; only "Reset progress" removes it */
const bu=b=>{const p=b[3]();return p[0]>=p[1]||(PS.d.seen||[]).includes(b[0])||!!(PS.d.achAt||{})[b[0]]};
/* ===== Leaderboard: only registered players, ranked by the server. The demo profiles (js/demo.js) stand below it, without a rank ===== */
const DM=typeof DEMO==='undefined'?{users:[],posts:[]}:DEMO,dmUser=n=>DM.users.find(u=>u.name===n);
const dmName=n=>dmUser(n)?`<button class="dn" type="button" data-demo="${esc(n)}" aria-haspopup="dialog">${esc(n)}</button>`:esc(n);
const LB={};
function lbGet(p){const b=LB[p]||(LB[p]={rows:null,at:0,busy:false,err:''});if(!b.busy&&Date.now()-b.at>3e4){b.busy=true;PSA.call('leaderboard',null,{query:{period:p}}).then(r=>{b.rows=r.rows;b.hidden=r.hidden;b.err=''},e=>{b.err=e.message}).finally(()=>{b.busy=false;b.at=Date.now();renderAll()})}return b}
const row=p=>`<div class="row${p.demo?'':` r${p.rank}`}${p.you?' me':''}"><span class="rk">${p.demo?'':p.rank}</span><img class="pa" src="${A(p.hero)}" alt=""><div><b>${p.demo?dmName(p.name):esc(p.name)}${p.you?' (You)':''}</b>${p.demo?' <span class="tag demo dt">Demo</span>':''}<div class="muted">Lvl ${p.level} | ${fmt(p.points)} pts</div></div><span class="pts">${fmt(p.xp)} XP</span></div>`;
const lbNote=t=>`<p class="muted note" style="margin:10px 0 16px">${t}</p>`;
function lbHtml(p,max){const b=lbGet(p);if(!b.rows)return lbNote(b.err?'The leaderboard could not be loaded. '+esc(b.err):'Loading the leaderboard…');
 const L=max?b.rows.filter(r=>r.rank<=max).slice(0,max):b.rows,demo=DM.users.slice(0,max?max-L.length:DM.users.length);
 return(L.length?L.map(row).join(''):lbNote(p==='alltime'?'No player has earned XP yet. The first place is still free!':'No player has earned XP in this period yet. The first place is still free!'))
  +(b.hidden?lbNote('You are hidden from the leaderboard (Privacy settings).'):PSA.on?'':lbNote(`<a class="grad" href="${PSB}login?next=community%23leaderboard">Log in</a> or <a class="grad" href="${PSB}register?next=community%23leaderboard">register</a> to appear here. Guest progress is not ranked.`))
  +(demo.length?`<h3 class="mt">Demo profiles</h3>`+lbNote('Made-up examples. They are not players and have no place in the ranking.')+demo.map(d=>row({demo:true,name:d.name,hero:d.hero,level:d.level,xp:d.xp[p],points:d.pts[p]})).join(''):'')}
const recent=k=>[...PS.d.ledger].reverse().slice(0,k);
/* ===== Community: posts of registered players come from the server. A guest's own posts stay in this browser and say so.
   The labelled sample posts of the demo profiles always come last, after every real post. ===== */
const CM={posts:null,at:0,busy:false,err:'',v:0};
function cmGet(){if(CM.busy||Date.now()-CM.at<3e4)return;const v=CM.v;CM.busy=true;PSA.call('community.list').then(r=>{if(v===CM.v)CM.posts=r.posts;CM.err=''},e=>{CM.err=e.message}).finally(()=>{CM.busy=false;CM.at=Date.now();renderPosts()})}
const cmTake=r=>{if(r&&r.posts){CM.posts=r.posts;CM.v++;CM.at=Date.now()}renderPosts();return r};
const DEL=(k,v,t)=>`<button class="dl" type="button" data-${k}="${v}" aria-label="${t}">Delete</button>`;
const postCard=p=>`<div class="card post"><div class="row"><img class="pa" src="${p.hero?A(p.hero):PSB+'assets/icons/logo.svg'}" alt=""><div><b>${p.demo?dmName(p.name):esc(p.name)}</b> ${p.tag?`<span class="tag demo">${p.tag}</span>`:''}<div class="muted">${esc(p.sub)}</div></div></div><p style="margin:10px 0;white-space:pre-line">${esc(p.text)}</p>${p.cms}<p style="margin-top:10px">${p.act}</p></div>`;
const likeBtn=(k,id,on,n)=>`<button class="like${on?' on':''}" type="button" data-${k}="${id}" aria-pressed="${on}">Like ${n}</button>`;
function renderPosts(){if(!$('#posts'))return;cmGet();const D=PS.d,L=[];
 if(!PSA.on)D.posts.forEach(p=>L.push([p.id,D.set.priv.comm?uname():'Anonymous Voyager',D.set.priv.comm?PlayAvatar.get():'','Lvl '+PS.lvl+' | '+new Date(p.ts).toLocaleString(),p.t,0,[],'ONLY ON THIS DEVICE']));
 const real=(CM.posts||[]).map(p=>postCard({hero:p.hero,name:p.name+(p.mine?' (You)':''),sub:(p.level?'Lvl '+p.level+' | ':'')+new Date(p.ts).toLocaleString()+(p.edited?' | edited':''),text:p.text,
  cms:p.comments.map(c=>`<p class="cm"><b>${esc(c.name)}${c.mine?' (You)':''}:</b> ${esc(c.text)}${c.mine?' '+DEL('rdelcm',c.id,'Delete this comment'):''}</p>`).join(''),
  act:likeBtn('rlike',p.id,p.liked,p.likes)+` <button class="like" type="button" data-rcm="${p.id}">Comment</button>`+(p.mine?` <button class="like" type="button" data-redit="${p.id}">Edit post</button> <button class="like" type="button" data-rdelpost="${p.id}">Delete post</button>`:'')})).join('');
 if(CM.posts||CM.err)DM.posts.forEach(p=>{const u=dmUser(p.name);L.push([p.id,u.name,u.hero,'Lvl '+u.level+' | demo profile',p.text,p.likes,p.cms,'SAMPLE POST'])});
 const card=p=>{const l=D.liked.includes(p[0]),own=p[7][0]==='O',cs=[...p[6].map(c=>[c,-1]),...(PSA.on?[]:D.cm[p[0]]||[]).map((c,i)=>[c,i])];
  return postCard({hero:p[2],name:p[1],demo:!own,tag:p[7],sub:p[3],text:p[4],cms:cs.map(c=>`<p class="cm">${esc(c[0])}${c[1]<0?'':' '+DEL('delcm',p[0]+'|'+c[1],'Delete this comment')}</p>`).join(''),
   act:PSA.on?'':likeBtn('like',p[0],l,p[5]+(l?1:0))+` <button class="like" type="button" data-cm="${p[0]}">Comment</button>`+(own?` <button class="like" type="button" data-delpost="${p[0]}">Delete post</button>`:'')})},
  mine=L.filter(p=>p[7][0]==='O').map(card).join(''),demo=L.filter(p=>p[7][0]!=='O').map(card).join('');
 put('#posts',(PSA.on?'':lbNote(`You are playing as a guest: your posts and comments stay on this device. <a class="grad" href="${PSB}login?next=community">Log in</a> to talk with everyone.`))+(CM.err?lbNote('The posts of other players could not be loaded. '+esc(CM.err)):CM.posts?'':lbNote('Loading posts…'))+mine+real+(demo?lbNote('Sample posts from demo profiles. They show what the community can look like and are not written by real players.')+demo:''))}
/* small window about a demo profile */
function demoShow(n){const u=dmUser(n);if(!u)return;const D=document.createElement('dialog'),back=n&&document.activeElement,got=[u.level>=5,u.games>=10,u.quests>=5,u.xp.alltime>=1000,DM.posts.some(p=>p.name===n),u.distinct>=3];D.className='ask dprof';D.setAttribute('aria-labelledby','dpT');
 D.innerHTML=`<div class="row"><img class="pa" src="${A(u.hero)}" alt=""><div><h3 id="dpT">${esc(u.name)}</h3><span class="tag demo">Demo profile</span></div></div><p>${esc(u.bio)}</p><p class="muted">Level ${u.level} | ${fmt(u.xp.alltime)} XP | ${u.games} games<br>Favourite game: ${esc(u.fav)}</p><p class="muted">Achievements ${got.filter(Boolean).length} / ${BADGES.length}</p><div class="chips">${BADGES.filter((b,i)=>got[i]).map(b=>`<span class="tag">${b[0]}</span>`).join('')||'<span class="muted">None yet</span>'}</div><p class="muted">Sample activity</p>${u.acts.map(a=>`<p class="cm">${esc(a)}</p>`).join('')}<p class="muted dpn">This is a fictional profile, not a real player.</p><button class="btn s" type="button">Close</button>`;
 const end=()=>{if(!D.isConnected)return;D.remove();if(back&&back.isConnected)back.focus()};D.lastElementChild.onclick=end;D.addEventListener('cancel',e=>{e.preventDefault();end()});D.addEventListener('close',end);document.body.append(D);D.showModal();D.lastElementChild.focus();D.scrollTop=0}
const needLogin=()=>{if(PSA.on)return false;toast('Please log in to talk with other players.');return true};
let gf='All',lbp='weekly',gs=0,gStart=0,cur=null;
const put=(s,h)=>{const e=$(s);if(e)e.innerHTML=h};
/* cover art of a game: the picture from Game Management, or public/assets/images/games/<game id>.webp, sources in docs/ARTWORK_ATTRIBUTION.md; the colours show until the picture is there */
const gcover=g=>`<div class="cover" style="--h:${HUE[g.c]||"#a855f7,#22d3ee"}"><img src="${g.cover?esc(g.cover):`${PSB}assets/images/games/${g.id}.webp`}" width="960" height="576" alt="${esc(g.t)} cover art" loading="lazy" decoding="async"></div>`;
const gcard=g=>{if(!g)return"";return `<div class="card gm reveal">${gcover(g)}<div class="in"><h3>${esc(g.t)}</h3><p><span class="tag">${esc(g.c)}</span> ${g.diff?`<span class="tag">${esc(g.diff)}</span> `:""}${g.mp?`<span class="tag">Multiplayer</span> `:""}${g.conn?`<span class="tag ok-t">Earns rewards</span>`:`<span class="tag demo">No rewards${g.src?'':' yet'}</span>`}</p><p class="muted">${esc(g.d)}</p><p class="muted">${esc(g.dur)}${g.cdn||g.src==='external'?" | needs internet":""}</p><a class="btn s" href="${PSB}games?play=${g.id}">Play</a></div></div>`};
const ptxt=(q,p)=>`${p[0]} / ${p[1]}`;
function renderAll(){
 if($('#featured')&&!$('#featured .gm')){ // the games never change: drawn once, so the covers do not flicker
  put('#featured',['match-it-up','candy-crush','sudoku'].map(gameById).map(gcard).join(''));
  put('#popular',CATALOG.map(gcard).join(''));
 }
 if($('#lb'))put('#lb',lbHtml('weekly',5));
 put('#lbTabs',[['weekly','Weekly'],['monthly','Monthly'],['alltime','All Time']].map(t=>`<button class="chip${t[0]===lbp?' on':''}" data-p="${t[0]}">${t[1]}</button>`).join(''));
 if($('#lbFull'))put('#lbFull',lbHtml(lbp));
 if($('#players')){const b=lbGet('weekly'),L=(b.rows||[]).slice(0,4);put('#players',L.map(p=>`<div class="card"><img src="${PlayAvatar.src(p.hero)}" srcset="${A(p.hero)} 240w, ${PlayAvatar.src(p.hero)} 864w" sizes="(max-width:900px) 45vw, 240px" loading="lazy" alt="" style="width:100%;aspect-ratio:3/4;object-fit:contain;margin-bottom:10px"><h3>${esc(p.name)}</h3><p class="muted">Lvl ${p.level} | ${fmt(p.xp)} XP</p></div>`).join('')||`<p class="muted" style="grid-column:1/-1">${b.rows?'Nobody has earned XP this week yet. Finish a game to be the first.':b.err?'The players could not be loaded.':'Loading players…'}</p>`)}
 put('#activity',recent(4).map(e=>`<div class="row"><span class="tag">YOU</span><div>${esc(e.label)}<div class="muted">${new Date(e.ts).toLocaleDateString()} | ${e.xp?'+'+e.xp+' XP ':''}${e.pts>0?'+'+e.pts+' PTS':''}${e.pts<0?e.pts+' PTS':''}</div></div></div>`).join('')||'<p class="muted">Nothing yet. Your own rewards appear here.</p>');
 put('#challenges',QUESTS.map(q=>{const p=q[4](),done=p[0]>=p[1],cl=PS.has(`quest:${q[0]}:${PS.today}`);return `<div class="card reveal"><h3>${q[1]}</h3><p class="muted">${q[2]}</p><div class="bar"><i style="width:${p[0]/p[1]*100}%"></i></div><p class="muted">${ptxt(q,p)}</p><p><b class="grad">+${q[3]} XP</b></p>${!PSA.on&&!done&&!cl&&(q[0]==='morning'||q[0]==='hero')?`<a class="btn o s" href="${PSB}login">Log in to do this</a>`:`<button class="btn s" data-claim="${q[0]}" ${cl||!done?'disabled':''}>${cl?'Claimed today':done?'Claim reward':'In progress'}</button>`}</div>`}).join(''));
 put('#achievements',BADGES.map(b=>`<div class="card reveal"><img class="ico" src="${PSB}assets/icons/${b[2]}.svg" alt=""><h3>${b[0]}</h3><p class="muted">${b[1]}</p><span class="tag${bu(b)?'':' demo'}">${bu(b)?'Unlocked':'Locked'}</span></div>`).join(''));
 put('#streakStat',PS.streak()+' Days');
 renderPosts();
 const nv=$('#navAvatar');if(nv)nv.src=A(PlayAvatar.get());
 document.querySelectorAll('.reveal:not(.v)').forEach(e=>io.observe(e));
}
/* a page brought back by the Back button must not keep the leaving fade */
addEventListener('pageshow',()=>document.body.classList.remove('out'));
document.addEventListener('click',async e=>{const t=e.target,c=s=>t.closest(s);let x;
 if(x=c('[data-demo]'))demoShow(x.dataset.demo);
 else if(x=c('.chip[data-p]')){lbp=x.dataset.p;renderAll()}
 else if(x=c('[data-claim]')){const q=QUESTS.find(q=>q[0]===x.dataset.claim);x.disabled=true;const r=await PS.claimQuest(q[0]);if(r)toast(`Quest complete! +${q[3]} XP`,'xp');else if(r===false)toast(PS.has(`quest:${q[0]}:${PS.today}`)?'Already claimed today.':'Finish the task first to claim this reward.');renderAll()}
 else if(x=c('[data-rlike]')){if(needLogin())return;const id=+x.dataset.rlike,p=CM.posts.find(p=>p.id===id);x.disabled=true;if(cmTake(await PSA.run('community.like',{post:id,on:!p.liked}))&&!p.liked)toast('Post liked','comm')}
 else if(x=c('[data-rcm]')){if(needLogin())return;const v=await ask({title:'Write a comment',field:'Your comment',ok:'Add comment'});if(v&&cmTake(await PSA.run('community.comment',{post:+x.dataset.rcm,text:v})))toast('Comment added','comm')}
 else if(x=c('[data-redit]')){const id=+x.dataset.redit,p=CM.posts.find(p=>p.id===id),v=p&&await ask({title:'Edit your post',field:'Your post',ok:'Save changes',value:p.text,max:500});if(v&&v!==p.text&&cmTake(await PSA.run('community.editPost',{id,text:v})))toast('Post updated','comm')}
 else if(x=c('[data-rdelpost]')){if(await ask({title:'Delete this post?',text:'The post and all its comments are removed for everyone. XP you earned is kept. This cannot be undone.',ok:'Delete post'})&&cmTake(await PSA.run('community.deletePost',{id:+x.dataset.rdelpost})))toast('Post deleted','comm')}
 else if(x=c('[data-rdelcm]')){if(await ask({title:'Delete this comment?',text:'This cannot be undone.',ok:'Delete comment'})&&cmTake(await PSA.run('community.deleteComment',{id:+x.dataset.rdelcm})))toast('Comment deleted','comm')}
 else if(x=c('[data-like]')){const id=+x.dataset.like,i=PS.d.liked.indexOf(id);if(i<0){PS.d.liked.push(id);PS.mark('social');toast('Post liked','comm')}else PS.d.liked.splice(i,1);PS.save();renderAll()}
 else if(x=c('[data-cm]')){const id=x.dataset.cm;ask({title:'Write a comment',field:'Your comment',ok:'Add comment'}).then(v=>{if(!v)return;PS.sync();(PS.d.cm[id]=PS.d.cm[id]||[]).push((PS.d.set.priv.comm?uname():'Anonymous Voyager')+' (You): '+v);PS.save();toast('Comment added','comm');renderAll()})}
 else if(x=c('[data-delpost]')){const id=+x.dataset.delpost;ask({title:'Delete this post?',text:'The post and its comments are removed. XP you earned is kept. This cannot be undone.',ok:'Delete post'}).then(y=>{if(!y)return;PS.sync();PS.d.posts=PS.d.posts.filter(p=>p.id!==id);delete PS.d.cm[id];PS.d.liked=PS.d.liked.filter(i=>i!==id);PS.save();PS.fire();toast('Post deleted','comm')})}
 else if(x=c('[data-delcm]')){const [id,i]=x.dataset.delcm.split('|'),was=(PS.d.cm[id]||[])[i];ask({title:'Delete this comment?',text:'This cannot be undone.',ok:'Delete comment'}).then(y=>{if(!y)return;PS.sync();const L=PS.d.cm[id]||[],n=L[i]===was?+i:L.indexOf(was);if(n>=0)L.splice(n,1);if(!L.length)delete PS.d.cm[id];PS.save();renderAll();toast('Comment deleted','comm')})}
 else if(t.id==='postBtn'&&PSA.on){const v=$('#newPost').value.trim();if(!v)return;t.disabled=true;const r=cmTake(await PSA.run('community.post',{text:v}));t.disabled=false;if(r){$('#newPost').value='';toast(r.first?'+30 Community XP':'Posted. Community XP is limited to your first post each day.',r.first?'xp':'comm')}}
 else if(t.id==='postBtn'){const v=$('#newPost').value.trim();if(v){PS.d.posts.unshift({id:PS.now(),t:v,ts:PS.now()});PS.mark('social');const r=PS.award('post:'+PS.today,'First community post of the day',30,0);PS.save();$('#newPost').value='';toast(r?'+30 Community XP':'Posted. Community XP is limited to your first post each day.',r?'xp':'comm');PS.fire();renderAll()}}
 else if(plainClick(e)&&(x=c('a[href]'))&&!x.target&&!x.hasAttribute('download')&&x.origin===location.origin&&x.pathname!==location.pathname&&!x.hash){e.preventDefault();document.body.classList.add('out');setTimeout(()=>location=x.href,230)}});
const cf=$('#contactForm');if(cf)cf.onsubmit=e=>{e.preventDefault();cf.reset();toast('Demo form: messages are not sent anywhere yet.')};
$('#themeBtn').onclick=()=>{PS.d.set.theme=document.documentElement.dataset.theme==='dark'?'light':'dark';PS.save();applyTheme(true);PS.fire()};
const menu=$('#menu'),mov=$('#menuOv'),bg=$('.burger');
function menuActive(){const f=location.pathname.slice(PSB.length)||'home',L=[...menu.querySelectorAll('a')];L.forEach(a=>a.classList.remove('on'));const mine=L.filter(a=>a.dataset.f===f),hit=mine.find(a=>{if(a.dataset.sec==='vault-s'&&document.body.dataset.view==='achievements')return true;const e=a.dataset.sec&&document.getElementById(a.dataset.sec);if(!e)return false;const r=e.getBoundingClientRect();return r.top<=170&&r.bottom>170});(hit||mine.find(a=>!a.dataset.sec)||mine[0])?.classList.add('on')}
function menuOpen(o){menu.classList.toggle('open',o);mov.classList.toggle('open',o);menu.setAttribute('aria-hidden',!o);
 for(const e of menu.parentElement.children)if(e!==mov)e.inert=e===menu?!o:o; // Tab stays in the open menu
 bg.setAttribute('aria-expanded',o);document.body.style.overflow=o?'hidden':'';if(o){menuActive();$('#menuX').focus()}else bg.focus()}
bg.onclick=()=>menuOpen(true);$('#menuX').onclick=mov.onclick=()=>menuOpen(false);
menu.addEventListener('click',e=>{if(e.target.closest('a'))menuOpen(false)});menu.inert=true;
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&menu.classList.contains('open'))menuOpen(false)});
const io=new IntersectionObserver(es=>es.forEach(x=>x.isIntersecting&&x.target.classList.add('v')),{threshold:.1});
document.addEventListener('avatarchange',e=>{if(PSA.on)return renderAll();if(PS.d.hero!==e.detail){PS.d.hero=e.detail;PS.mark('hero')}PS.save();renderAll()});
/* small, rare celebration for genuine milestones only (skipped for reduced motion) */
function celebrate(){if(PS.d.set.reduce||matchMedia('(prefers-reduced-motion: reduce)').matches||document.querySelector('.burst'))return;const b=document.createElement('div');b.className='burst';for(let i=0;i<18;i++){const s=document.createElement('i'),a=i/18*6.283,d=70+Math.random()*70;s.style.cssText=`--x:${Math.cos(a)*d}px;--y:${Math.sin(a)*d-30}px;--h:${Math.round(Math.random()*360)}`;b.append(s)}document.body.append(b);setTimeout(()=>b.remove(),1300)}
function badgeCheck(){if(PSA.on)return; // the server decides and reports what is new
 const D=PS.d,u=BADGES.filter(bu).map(b=>b[0]);
 /* level milestone: baseline is set silently the first time, celebrated only when the level really rises */
 if(D.lvlSeen==null){D.lvlSeen=PS.lvl}else if(PS.lvl>D.lvlSeen){D.lvlSeen=PS.lvl;(D.log=D.log||[]).push({t:'level',label:'Reached Level '+PS.lvl,ts:PS.now()});toast('Level up! You reached Level '+PS.lvl,'xp');celebrate()}else if(PS.lvl<D.lvlSeen)D.lvlSeen=PS.lvl;
 if(!D.seen){D.seen=u;PS.save();return}
 const nu=u.filter(x=>!D.seen.includes(x));
 nu.forEach(x=>{D.achAt=D.achAt||{};D.achAt[x]=PS.now();(D.log=D.log||[]).push({t:'ach',label:'Achievement unlocked: '+x,ts:PS.now()});toast('Achievement unlocked: '+x,'ach')});
 if(nu.length)celebrate();
 D.seen=u;PS.save()}
let shownDay=PS.today;
function remindTick(){if(PS.today!==shownDay){shownDay=PS.today;PS.sync();PS.fire()}const n=new Date(PS.now()),hm=String(n.getHours()).padStart(2,'0')+':'+String(n.getMinutes()).padStart(2,'0'),D=PS.d;if(hm<D.set.remind||D.reminded===PS.today)return;D.reminded=PS.today;PS.save();const o=QUESTS.filter(q=>!PS.has(`quest:${q[0]}:${PS.today}`)).length;if(o)toast(`Daily challenges: ${o} reward${o>1?'s':''} still to earn today.`,'daily');if(!D.moods.some(m=>m.day===PS.today))toast('Wellness reminder: log how you feel today.','well')}
document.addEventListener('psupdate',()=>{badgeCheck();renderAll()});document.addEventListener('psachange',()=>{for(const k in LB)LB[k].at=0;renderAll()});document.addEventListener('visibilitychange',()=>{PS.sync();renderAll()});
/* another tab changed the shared record (sent by avatar.js): show it here without announcing it a second time */
document.addEventListener('avatarremote',()=>{PS.sync();applyTheme();renderAll()});
renderAll();
badgeCheck();setInterval(remindTick,30000);remindTick();
/* a link to a section lands on it, also when the leaderboard or posts above it arrive a moment later; stops as soon as the visitor scrolls */
if(location.hash&&!document.querySelector('.view')){const t=document.getElementById(decodeURIComponent(location.hash.slice(1)));if(t){const go=()=>t.scrollIntoView({behavior:'instant'}),ro=new ResizeObserver(go),stop=()=>ro.disconnect();setTimeout(()=>{go();ro.observe($('#main'))},60);['wheel','touchstart','keydown','pointerdown'].forEach(e=>addEventListener(e,stop,{once:true,passive:true}));setTimeout(stop,5000)}}
