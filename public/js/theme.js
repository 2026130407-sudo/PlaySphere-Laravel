/* One light or dark theme for the whole website: the player side and the admin side both load this file, before the first paint.
   The choice is kept in this browser under one key, so it stays the same after a login, a logout and on the other side.
   A logged-in player also has it in their account (js/main.js); u remembers whose account that was, a what it is known to contain,
   at the time of the last change here: so a change made on another device is noticed. */
window.PSTheme=(()=>{
const KEY='ps_theme',root=document.documentElement,system=matchMedia('(prefers-color-scheme: dark)'),
 ok=t=>['light','dark','system'].includes(t)?t:'',
 read=k=>{try{return JSON.parse(localStorage.getItem(k))||{}}catch(e){return{}}},
 write=s=>{try{localStorage.setItem(KEY,JSON.stringify(s))}catch(e){}};
let now='dark';
function apply(t){now=ok(t)||now;const shown=now==='system'?(system.matches?'dark':'light'):now;
 root.dataset.theme=root.dataset.bsTheme=shown;document.dispatchEvent(new CustomEvent('themeshown',{detail:now}))}
/* the choice that counts now. account: public key of the player who is logged in; saved: what that account or the guest record says */
function take(saved,account){const s=read(KEY),mine=ok(saved);
 if(!account)return ok(s.t)||mine||'dark';
 if(ok(s.t)&&(s.u!==account||!mine||!s.a||mine===s.a||mine===s.t)){write({...s,u:account,a:mine});return s.t}
 if(ok(s.t)&&Date.now()-(s.at||0)<1e4)return s.t;   // a change made here a moment ago may still be on its way to the server
 if(mine)write({t:mine,u:account,a:mine});return mine||'dark'}
/* the account was told to remember t */
function sent(t,account){const s=read(KEY);if(s.u===account)write({...s,a:t,at:Date.now()})}
function choose(t){write({...read(KEY),t,at:Date.now()});apply(t)}
const guest=()=>(read('ps_state2').set||{}).theme;
addEventListener('storage',e=>{if(e.key===KEY&&ok(read(KEY).t))apply(read(KEY).t)});   // changed in another tab
addEventListener('pageshow',e=>{if(e.persisted)apply(take(guest()))});
system.addEventListener('change',()=>apply(now));
/* a button with data-theme-toggle needs no other script */
document.addEventListener('click',e=>{if(e.target.closest('[data-theme-toggle]'))choose(root.dataset.theme==='dark'?'light':'dark')});
return{take,choose,sent,apply,guest}})();
