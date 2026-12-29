/* Accounts in the browser. PS_BOOT (written into every page by the server) says who is logged in; this file talks to the server.
   Logged in: XP, points, saves and choices come from the server, and nothing here can add XP by itself.
   Guest: everything stays in this browser, exactly as before. Guest and account data are never mixed. */
const PSA=(()=>{
const B=window.PS_BOOT||{},user=B.user||null,KEYS=B.saveKeys||null,shift=B.now?B.now-Date.now():0,wait=ms=>new Promise(r=>setTimeout(r,ms));
const st={get(k){try{return localStorage.getItem(k)}catch(e){return null}},set(k,v){try{localStorage.setItem(k,v);return true}catch(e){return false}},del(k){try{localStorage.removeItem(k)}catch(e){}},json(k){try{return JSON.parse(st.get(k))}catch(e){return null}}};

/* ---------- talking to the server ---------- */
class ApiFail extends Error{constructor(code,msg,x){super(msg);this.code=code;Object.assign(this,x)}}
let lost=false;
async function call(route,data,o={}){
 let r,j;
 try{r=await fetch(PSB+'api/'+route.replace('.','/')+(o.query?'?'+new URLSearchParams(o.query):''),{method:data?'POST':'GET',credentials:'same-origin',cache:'no-store',keepalive:!!o.last,
   headers:data?{'Content-Type':'application/json','X-Requested-With':'PlaySphere','Accept':'application/json','X-PlaySphere-Page':B.page||'','X-CSRF-TOKEN':B.csrf||''}:{'Accept':'application/json'},body:data?JSON.stringify(data):undefined})}
 catch(e){throw new ApiFail('offline','No connection to PlaySphere. Please check your internet connection and try again.')}
 try{j=await r.json()}catch(e){throw new ApiFail('unavailable','PlaySphere accounts are not available right now. Please try again later.')}
 if(!j.ok){if(user&&(j.error==='login_required'||j.error==='stale_page'))ended();throw new ApiFail(j.error,j.message,{fields:j.fields,rev:j.rev})}
 return j;
}
const bar=html=>{document.getElementById('authBar')?.remove();const t=document.createElement('div');t.id='authBar';t.className='toast warn';t.setAttribute('role','alert');t.innerHTML=html;document.body.append(t);return t};
function ended(){if(lost)return;lost=true;bar(`Your login has ended, so new progress is not saved. <a class="grad" href="${PSB}login?next=${encodeURIComponent(here())}">Log in again</a>`)}
const here=()=>(location.pathname.slice(PSB.length)||'home')+location.search+location.hash;
/* after login only pages of this site can be opened */
const next=()=>{const n=new URLSearchParams(location.search).get('next')||'';return PSB+(/^(home|about|community|games|learn|profile|articles(\/[a-z0-9-]{1,120})?)(\?(play|game)=[a-z0-9-]{1,40})?(#[a-z-]{1,30})?$/.test(n)?n.replace(/^home/,''):'profile')};
const ping=k=>st.set(k,Date.now()+'.'+Math.random());
addEventListener('storage',e=>{if(e.key==='ps_auth_ping')location.reload();else if(e.key==='ps_acct_ping'&&user)refresh()});
addEventListener('pageshow',e=>{if(e.persisted)location.reload()});   // the Back button must not show a page from before a login or logout

/* ---------- saved games: the games use fixed names in browser storage, so the storage has one owner at a time ---------- */
const OWN='ps_saves_owner',BAG='ps_saves:',who=user?user.key:'guest',BASE=user?'ps_save_base:'+user.key:'';
const hash=s=>{let a=0xdeadbeef,b=0x41c6ce57;for(let i=0;i<s.length;i++){const c=s.charCodeAt(i);a=Math.imul(a^c,2654435761);b=Math.imul(b^c,1597334677)}a=Math.imul(a^a>>>16,2246822507)^Math.imul(b^b>>>13,3266489909);b=Math.imul(b^b>>>16,2246822507)^Math.imul(a^a>>>13,3266489909);return s.length+'.'+(b>>>0).toString(36)+(a>>>0).toString(36)};
const snap=g=>{const o={};[...KEYS[g]].sort().forEach(k=>{const v=st.get(k);if(v!==null)o[k]=v});return o},mark=g=>hash(JSON.stringify(snap(g))),EMPTY=hash('{}');
const bases=()=>st.json(BASE)||{},base=g=>bases()[g]||{rev:0,h:EMPTY},setBase=(g,b)=>{const a=bases();a[g]=b;st.set(BASE,JSON.stringify(a))};
let savesOk=!!KEYS;
/* whoever is logged in now owns the storage: the previous owner's saves are put aside under their own name */
(function claim(){
 if(!KEYS)return;const cur=st.get(OWN)||'guest';if(cur===who)return;
 const all=Object.values(KEYS).flat(),bag={};
 if(cur==='guest')all.forEach(k=>{const v=st.get(k);if(v!==null)bag[k]=v});
 else{ // an account leaves nothing behind except saves that could not be uploaded yet
  const B0='ps_save_base:'+cur,old=st.json(B0)||{},keep={};for(const g in KEYS){const s=snap(g);if(hash(JSON.stringify(s))!==(old[g]?old[g].h:EMPTY)){Object.assign(bag,s);keep[g]=old[g]||{rev:0,h:EMPTY}}}
  if(Object.keys(keep).length)st.set(B0,JSON.stringify(keep));else st.del(B0);
 }
 if(Object.keys(bag).length&&!st.set(BAG+cur,JSON.stringify(bag))){savesOk=false;return} // storage full: touch nothing and upload nothing
 all.forEach(st.del);const mine=st.json(BAG+who)||{};for(const k in mine)if(all.includes(k))st.set(k,mine[k]);st.set(OWN,who);st.del(BAG+who);
})();
let playing=null,timer=0,warned='';
const tell=m=>{if(warned===m)return;warned=m;toast(m)};
async function push(g,last){
 if(!savesOk||!user||lost)return false;const data=snap(g),h=hash(JSON.stringify(data)),b=base(g);if(h===b.h)return true;
 try{const r=await call('saves.store',{game:g,rev:b.rev,data},{last});setBase(g,{rev:r.rev,h});if(playing===g&&warned){warned='';toast('Your saved game is up to date again.')}return true}
 catch(e){
  if(e.code==='conflict'){if(base(g).rev!==b.rev)return false; // another tab of this browser was faster: next round
   if(g==='_shared'||playing!==g){await pull(g).catch(()=>{});return false}
   st.set('ps_conflict:'+who+':'+g,JSON.stringify(data));clearInterval(timer);tell('This game was also played on another device, and that newer save was kept. Restart the game to load it.')}
  else if(playing===g)tell(e.code==='bad_save'?e.message:'Your saved game could not be uploaded. It stays in this browser and PlaySphere will try again.');
  return false}
}
function write(g,data){KEYS[g].forEach(k=>{if(typeof data[k]==='string')st.set(k,data[k]);else st.del(k)})}
async function pull(g){
 const r=await call('saves.load',null,{query:{game:g==='_shared'?'2048':g}});
 for(const x of g==='_shared'?['_shared']:[g,'_shared']){const s=r.saves[x],b=base(x),dirty=mark(x)!==b.h;
  if(s.rev===b.rev){if(dirty)await push(x);continue}
  if(dirty&&x!=='_shared'){st.set('ps_conflict:'+who+':'+x,JSON.stringify(snap(x)));toast('A newer save from another device was loaded.')}
  write(x,s.data);setBase(x,{rev:s.rev,h:mark(x)})}
}
const pushAll=async last=>{if(user&&savesOk)await Promise.all(Object.keys(KEYS).map(g=>push(g,last)))};
/* open a game with an account: load its save, and get a ticket that the server needs to accept a result */
async function openGame(g){stopGame();playing=g;warned='';
 const [a,b]=await Promise.allSettled([call('game.open',{game:g}),savesOk&&KEYS[g]?pull(g):null]);
 if(playing===g&&!KEYS?.[g])return a.status==='fulfilled'?a.value.play:null; // uploaded and external games keep nothing in this browser
 if(playing===g){clearInterval(timer);timer=setInterval(()=>{push(g);push('_shared')},5000)}
 if(b.status==='rejected')tell('Your saved game could not be loaded from your account. This game uses the copy in this browser.');
 return a.status==='fulfilled'?a.value.play:null}
function stopGame(){clearInterval(timer);const g=playing;playing=null;if(g&&KEYS?.[g])setTimeout(()=>{push(g);push('_shared')},400)}
const leave=()=>{sendPrefs(true);if(playing&&KEYS?.[playing]){push(playing,true);push('_shared',true)}};
if(user){addEventListener('pagehide',leave);document.addEventListener('visibilitychange',()=>{document.hidden?leave():refresh()})}

/* ---------- settings and goals: sent shortly after the last change ---------- */
let P=null,sent='',tm=0,sending=null;
const prefs=()=>{const d=P.d;return{set:d.set,goals:d.goals,mygoals:d.mygoals||[],avAnn:d.avAnn||[],reminded:d.reminded||'',goalLog:(d.log||[]).filter(l=>l.t==='goal').slice(-100).map(l=>({label:l.label,ts:l.ts}))}};
function queuePrefs(){clearTimeout(tm);tm=setTimeout(sendPrefs,400)}
async function sendPrefs(last){clearTimeout(tm);if(!P||lost)return;const p=prefs(),s=JSON.stringify(p);if(s===sent)return;const before=sent;sent=s;
 try{await(sending=call('prefs.save',p,{last:last===true}));changed()}catch(e){if(sent===s)sent=before;if(last!==true&&!lost)toast('Your settings could not be saved. '+e.message)}finally{sending=null}}
const changed=()=>{ping('ps_acct_ping');document.dispatchEvent(new Event('psachange'))};

/* ---------- the shared PS object, backed by the server ---------- */
let lastLook=Date.now(),later=0;
/* at most one look every 3 seconds; a look that came too early is done a little later, never dropped */
async function refresh(){if(!P||lost||later)return;const due=lastLook+3000-Date.now();if(due>0){later=setTimeout(()=>{later=0;refresh()},due);return}lastLook=Date.now();try{adopt((await call('state')).state);P.fire();document.dispatchEvent(new Event('avatarremote'))}catch(e){}}
function adopt(s){const p=JSON.stringify(prefs()),keep=p!==sent?prefs():null;P.load(s);
 if(keep){Object.assign(P.d,{set:keep.set,goals:keep.goals,mygoals:keep.mygoals,avAnn:keep.avAnn,reminded:keep.reminded});P.d.log=P.d.log.filter(l=>l.t!=='goal').concat(keep.goalLog.map(l=>({t:'goal',...l})))}else sent=JSON.stringify(prefs())}
function announce(ev){(ev||[]).forEach(e=>e.t==='level'?toast('Level up! You reached Level '+e.level,'xp'):toast('Achievement unlocked: '+e.name,'ach'));if(ev&&ev.length)celebrate()}
/* one change on the server; undefined = it did not happen, and the player was told why */
async function run(route,data){
 try{const r=await call(route,data||{});if(r.state)adopt(r.state);P.fire();changed();setTimeout(()=>announce(r.events),0);return r}
 catch(e){if(!lost)toast(e.message);return undefined}}
function attach(PS){P=PS;sent=JSON.stringify(prefs());
 const num=(k,f)=>Object.defineProperty(PS,k,{get:()=>f(PS.d.totals||{})});
 num('xp',t=>t.xp||0);num('pts',t=>t.points||0);num('games',t=>t.games||0);num('opened',t=>t.opened||0);num('quests',t=>t.quests||0);num('distinct',t=>t.distinct||0);
 Object.assign(PS,{now:()=>Date.now()+shift,day:t=>new Date(+t+288e5).toISOString().slice(0,10), // the server's day: Asia/Kuala_Lumpur, always UTC+8
  sync:()=>false,save(){queuePrefs();return true},award:()=>false,mark(){},played(){},
  async spend(id){const r=await run('vault.collect',{id:+id.split(':')[1]});return r&&true},
  async claimQuest(id){const r=await run('quest.claim',{id});return r&&true},
  async logMood(mood){const r=await run('mood.log',{mood});return r&&r.first},
  async clearHistory(){return!!await run('progress.clear')},async resetAll(){return!!await run('progress.reset')},
  /* the same event number is repeated after a lost connection, so the server can never count it twice */
  async completeGame(game,m={}){if(!m.play)return'offline';
   for(let i=0;;i++){try{const r=await call('game.complete',{game,play:m.play,event:m.event,score:m.score||0});if(r.state)adopt(r.state);P.fire();changed();setTimeout(()=>announce(r.events),600);return r.result==='duplicate'&&i?r.was:r.result==='soon'&&r.same?'same':r.result}
    catch(e){if(!['offline','unavailable','server_error','rate_limited'].includes(e.code)||i>=4)return lost?'same':e.code==='unknown_play'?'expired':'offline';await wait([1000,3000,6000,12000][i])}}}
 })}

/* ---------- log in, register, log out ---------- */
async function enter(route,data){const r=await call(route,data);ping('ps_auth_ping');return r}
/* the server renews the login: this page goes on with the new tokens, other tabs load again */
async function changePassword(data){const r=await call('auth.password',data);B.page=r.page;B.csrf=r.csrf;ping('ps_auth_ping')}
async function logout(){
 try{if(sending)await sending.catch(()=>{});await sendPrefs();await pushAll();await call('auth.logout',{})}catch(e){if(!lost){toast('You are still logged in. '+e.message);return}}
 ping('ps_auth_ping');location.replace(PSB)}
document.addEventListener('click',e=>{const b=e.target.closest('[data-logout]');if(b){b.disabled=true;logout().finally(()=>b.disabled=false)}});
if(user&&B.entered)ping('ps_auth_ping');if(B.notice)addEventListener('load',()=>toast(B.notice)); // after a login with Google, Facebook or Apple
if(user)setTimeout(()=>pushAll(),1500);   // saves that could not be uploaded last time

/* ---------- guest progress that could be added to this account ---------- */
const guest={
 get id(){let g=st.get('ps_guest_id');if(!/^[a-f0-9]{32}$/.test(g||'')){g=[...crypto.getRandomValues(new Uint8Array(16))].map(x=>x.toString(16).padStart(2,'0')).join('');st.set('ps_guest_id',g)}return g},
 data(){const s=st.json('ps_state2')||{},bag=user?st.json(BAG+'guest')||{}:null,saves={};if(KEYS)for(const g in KEYS){const o={};KEYS[g].forEach(k=>{const v=bag?bag[k]:st.get(k);if(typeof v==='string')o[k]=v});if(Object.keys(o).length)saves[g]=o}
  return{state:typeof s==='object'&&!Array.isArray(s)?s:{},hero:st.get('ps_avatar')||'',saves}},
 get found(){if(st.get('ps_guest_moved'))return false;const g=this.data(),n=k=>Array.isArray(g.state[k])?g.state[k].length:0;return n('ledger')+n('sessions')+n('moods')+n('mygoals')+Object.keys(g.state.looks||{}).length+Object.keys(g.saves).filter(k=>k!=='_shared').length>0},
 send(route){const g=this.data();return call(route,{guestId:this.id,...g})},
 async move(){const r=await this.send('import.run');st.set('ps_guest_moved',String(Date.now()));adopt(r.state);P.fire();changed();document.dispatchEvent(new Event('avatarremote'));return r.summary}
};
return{take(s){adopt(s);P.fire();changed()},on:!!user,ready:B.ok===true,user,state:B.state,call,run,attach,openGame,stopGame,enter,changePassword,logout,next,here,guest,get lost(){return lost}};
})();
