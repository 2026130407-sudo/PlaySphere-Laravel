/* Home-page avatar companion: shows the saved avatar, speaks short messages built from real activity. */
(()=>{
const box=document.getElementById('companion');if(!box)return;
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const tts='speechSynthesis' in window&&'SpeechSynthesisUtterance' in window;
const WELCOME=['Welcome back! Ready to relax and play?',"It's great to see you again!","Let's make today a little better!"];
let msgs=[],i=0,said=false;
const voiceOn=()=>tts&&PS.d.set.avatarVoice!==false;
const hasHistory=()=>PS.d.ledger.length||PS.d.sessions.length||PS.d.moods.length;

/* every line below is only produced when the matching fact is true right now */
function build(){
 const L=[],S=PS.d.set,n=S.notif,ch=PlayAvatar.char(PlayAvatar.get());
 L.push({k:'hi',t:hasHistory()?WELCOME[(new Date().getDate())%WELCOME.length]:`Welcome to PlaySphere, ${uname()}! I'm ${ch.name}. Ready to relax and play?`});
 const open=QUESTS.filter(q=>!PS.has(`quest:${q[0]}:${PS.today}`)),ready=open.filter(q=>{const p=q[4]();return p[0]>=p[1]});
 const claimed=QUESTS.length-open.length;
 if(n.daily!==false){
  if(ready.length)L.push({k:'q',t:`You've finished ${ready.length===1?'a challenge':ready.length+' challenges'}! Claim your reward${ready.length>1?'s':''} on the challenges below.`});
  const todo=open.length-ready.length;if(todo>0)L.push({k:'q',t:`You've got ${todo} challenge${todo>1?'s':''} waiting for you!`});
 }
 if(claimed>0&&n.xp!==false)L.push({k:'d',t:`Great job completing ${claimed>1?claimed+' daily challenges':'your daily challenge'} today!`});
 if(n.ach!==false){const ann=PS.d.avAnn||[],nu=BADGES.filter(bu).map(b=>b[0]).filter(x=>!ann.includes(x));nu.forEach(x=>L.push({k:'a',t:`You've unlocked the ${x} achievement!`,badge:x}))}
 if(n.xp!==false&&PS.xp>0)L.push({k:'p',t:`Keep going! You're ${fmt(LEVEL_XP-PS.into)} XP away from Level ${PS.lvl+1}.`});
 if(n.xp!==false&&PS.streak()>=2)L.push({k:'p',t:`${PS.streak()} days in a row. Keep going, you're making progress!`});
 if(n.well!==false&&!PS.d.moods.some(m=>m.day===PS.today))L.push({k:'w',t:'How are you feeling today? Log your mood to earn Wellness XP.'});
 return L;
}
function markSeen(m){if(m&&m.badge){const a=PS.d.avAnn=PS.d.avAnn||[];if(!a.includes(m.badge)){a.push(m.badge);PS.save()}}}

/* ---- voice (browser text-to-speech; voices depend on device and browser) ---- */
function pickVoice(g){
 const v=speechSynthesis.getVoices().filter(x=>/^en/i.test(x.lang));if(!v.length)return null;
 const f=/female|zira|samantha|aria|jenny|hazel|susan|karen|moira|tessa|libby|sonia/i,m=/\bmale\b|david|mark|guy|daniel|george|alex|ryan|james|thomas/i;
 return v.find(x=>(g==='f'?f:m).test(x.name)&&!(g==='m'&&f.test(x.name)))||v.find(x=>/en-(GB|US)/i.test(x.lang))||v[0];
}
function speak(text){
 if(!voiceOn())return false;
 try{speechSynthesis.cancel();const u=new SpeechSynthesisUtterance(text),ch=PlayAvatar.char(PlayAvatar.get()),v=pickVoice(ch.g);
  if(v){u.voice=v;u.lang=v.lang}u.pitch=ch.g==='f'?1.12:.88;u.rate=.98;u.volume=.9;
  u.onstart=()=>box.classList.add('talk');u.onend=u.onerror=()=>box.classList.remove('talk');speechSynthesis.speak(u);return true}catch(e){return false}
}
function show(idx,say){
 if(!msgs.length)return;i=(idx+msgs.length)%msgs.length;const m=msgs[i];
 box.querySelector('#cmpText').textContent=m.t;box.classList.add('say');markSeen(m);
 said=!!say&&speak(m.t);
}
function render(){
 const L=PlayAvatar.loadout(),ch=PlayAvatar.char(L.char),on=voiceOn();
 PlayAvatar.wear(box.querySelector('#cmpImg'),ch.id);box.querySelector('#cmpImg').alt=ch.name;
 box.querySelector('#cmpName').textContent=ch.name;box.querySelector('#cmpRole').textContent=ch.role+' | '+PlayAvatar.cat(L.cat).name+' class';
 box.style.setProperty('--ac',PlayAvatar.cat(L.cat).accent);
 const au=PlayAvatar.aura(L.aura);box.querySelector('#cmpGear').innerHTML=au?`<span class="cmp-chip" title="Glow"><i class="sw" style="background:radial-gradient(circle,${au.c2},${au.c})"></i><span>${esc(au.name)} glow</span></span>`:'<span class="muted">Choose another character in the Avatar Studio (Profile page).</span>';
 const mute=box.querySelector('#cmpMute');mute.hidden=!tts;box.querySelector('#cmpReplay').hidden=!tts;
 mute.setAttribute('aria-pressed',!on);mute.textContent=on?'Voice on':'Voice off';mute.title=on?'Mute avatar voice':'Unmute avatar voice';
 box.querySelector('#cmpNote').textContent=tts?'Voice uses your browser\'s built-in text-to-speech, so how it sounds depends on your device. Click me for another message.':'Your browser has no text-to-speech, so I will talk in speech bubbles only.';
}
function refresh(keepMsg){const cur=msgs[i];msgs=build();if(keepMsg&&cur){const j=msgs.findIndex(m=>m.t===cur.t);i=j<0?0:j}else i=0;render();show(i,false)}

box.addEventListener('click',e=>{const t=e.target;
 if(t.closest('#cmpMute')){PS.d.set.avatarVoice=!voiceOn();PS.save();if(!voiceOn()&&tts)speechSynthesis.cancel();render();return}
 if(t.closest('#cmpReplay')){if(!voiceOn())toast('Avatar voice is muted. Unmute to hear me.');else speak(msgs[i].t);return}
 if(t.closest('#cmpImg,#cmpNext')){if(!said&&voiceOn())said=speak(msgs[i].t);else show(i+1,true)}
});
/* gear/character changes and other tabs */
['avatarchange','avatarremote'].forEach(ev=>document.addEventListener(ev,()=>refresh(true)));
/* data changes (quests, badges...) rebuild the list but keep the line on screen */
document.addEventListener('psupdate',()=>{const cur=msgs[i];msgs=build();const j=cur?msgs.findIndex(m=>m.t===cur.t):-1;if(j>=0)i=j;render()});
if(tts)speechSynthesis.onvoiceschanged=()=>{};

/* first load: greeting once per browser session. Speech only if the browser already allows it (user has interacted); never auto-repeats. */
msgs=build();render();
const greeted=sessionStorage.getItem('ps_av_greeted');
if(!greeted){sessionStorage.setItem('ps_av_greeted','1');
 const allowed=navigator.userActivation?navigator.userActivation.hasBeenActive:false;
 show(0,allowed&&voiceOn());if(!allowed&&voiceOn())box.classList.add('hint')}
else{show(0,false);setTimeout(()=>box.classList.remove('say'),9000)}
box.addEventListener('click',()=>box.classList.remove('hint'),{once:true});
})();
