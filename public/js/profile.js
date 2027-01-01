/* MY PLAYSPHERE: profile hub (Overview / Wellness / Achievements / Avatar) + Settings view.
   Needs an account: every number comes from the player's records on the server. Nothing is invented. */
(()=>{
/* guests see what the dashboard is for, and that their progress in this browser is safe */
if(!PSA.on){
 const keep=PSA.guest.found,b=$('#gate');document.querySelectorAll('.view,#ptabsRow,#backBtn').forEach(x=>x.hidden=true);document.body.dataset.view='gate';
 $('#pTitle').textContent='My PlaySphere';$('#pSub').textContent='Your journey, your growth, your identity.';b.hidden=false;const n='?next='+encodeURIComponent(PSA.here());
 b.innerHTML=`<div class="card authcard"><h2>Log in to open your dashboard</h2><p class="muted">Your profile, achievements, Rewards Vault, wellness log and Avatar Studio belong to your account, so you find them on every device.</p>${keep?`<p class="gate-keep"><b>Your guest progress is safe.</b> This browser holds Level ${PS.lvl}, ${fmt(PS.xp)} XP and ${fmt(PS.pts)} points. After you log in, you can add it to your account once.</p>`:''}<div class="gr"><a class="btn" href="${PSB}login${n}">Login</a><a class="btn o" href="${PSB}register${n}">Create an account</a></div><p class="muted note" style="margin:16px 0 0">You can also keep playing as a guest in the <a class="grad" href="${PSB}games">Game Library</a>.</p></div>`;return}
const d=PS.d,av=()=>AVATARS.find(a=>a.id===PlayAvatar.get());
const MOODS=[['Happy','😊',95],['Relaxed','😌',88],['Neutral','😐',65],['Tired','😴',55],['Stressed','😫',40]];
const VAULT=[[1,'Celestial Princess Gown','Avatar Outfit',1200,'Legendary','trophy'],[2,'Starlight Crystal Crown','Headwear Accessory',950,'Epic','star'],[3,'Neon Galaxy Hoodie','Avatar Outfit',800,'Rare','shield'],[4,'Serenity Master Badge','Profile Badge',600,'Epic','star'],[5,'Aurora Floating Bag','Accessory',750,'Rare','shield'],[6,'Midnight Royalty Cape','Avatar Outfit',1500,'Legendary','trophy'],[7,'Lotus Meditation Aura','Magical Aura',1100,'Epic','star'],[8,'Cozy Comfort Slippers','Footwear',450,'Common','bolt']];
const catOf=id=>(gameById(id)||{}).c||'Other',gname=gameTitle,RELAX=CATS.concat('Other');
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const days=n=>[...Array(n)].map((_,i)=>PS.day(PS.now()-(n-1-i)*864e5));
const wd=i=>new Date(PS.now()-(6-i)*864e5).toLocaleDateString('en',{weekday:'short'});
const dur=s=>{const h=Math.floor(s/3600),m=Math.floor(s%3600/60);return h?h+'h '+String(m).padStart(2,'0')+'m':m?m+'m '+String(s%60).padStart(2,'0')+'s':s+'s'};
const actOn=x=>d.sessions.filter(s=>s.day===x).length+d.moods.filter(m=>m.day===x).length+d.ledger.filter(e=>e.day===x&&e.id.startsWith('quest:')).length+d.posts.filter(p=>PS.day(p.ts)===x).length;
const xpOn=x=>d.ledger.filter(e=>e.day===x).reduce((s,e)=>s+e.xp,0);
const bars=(vals,ds,n)=>{const m=Math.max(1,...vals);return vals.map((v,i)=>`<div title="${ds[i]}: ${v}">${v||''}<i style="height:${v/m*78}%"></i>${n===7?wd(i):(i%5===4||i===0?ds[i].slice(8):'')}</div>`).join('')};
const bar=(l,r,p)=>`<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;gap:8px"><span>${l}</span><b>${r}</b></div><div class="bar"><i style="width:${Math.min(100,p)}%"></i></div></div>`;
const GOALS={relax:['Complete games','verified game completions, last 7 days',()=>d.sessions.filter(s=>days(7).includes(s.day)&&RELAX.includes(catOf(s.game))).length,10],quests:['Complete daily challenges','daily challenges claimed, last 7 days',()=>d.ledger.filter(e=>e.id.startsWith('quest:')&&days(7).includes(e.day)).length,35],streak:['Maintain an activity streak','consecutive active days',()=>PS.streak(),30],mood:['Record your mood','days with a mood entry, last 7 days',()=>new Set(d.moods.map(m=>m.day).filter(x=>days(7).includes(x))).size,7]};
const B=n=>BADGES.find(b=>b[0]===n);
/* player title: only the best title whose requirement is really met */
const TITLES=[['Champion','Unlocked the Champion achievement',()=>bu(B('Champion'))],['Game Master','Unlocked the Game Master achievement',()=>bu(B('Game Master'))],['Guardian','Unlocked the Guardian achievement',()=>bu(B('Guardian'))],['Speed Demon','Unlocked the Speed Demon achievement',()=>bu(B('Speed Demon'))],['Sharpshooter','Unlocked the Sharpshooter achievement',()=>bu(B('Sharpshooter'))],['Team Player','Unlocked the Team Player achievement',()=>bu(B('Team Player'))],['Serenity Voyager','Reached Level 2',()=>PS.lvl>=2],['Awakened Voyager','Completed your first activity',()=>d.sessions.length+d.moods.length>0||d.ledger.some(e=>e.id.startsWith('quest:'))]];
const playerTitle=()=>{const t=TITLES.find(x=>x[2]());return t?[t[0],t[1]]:['New Voyager','Complete your first activity to earn a title']};
const activeDays=()=>new Set([...d.ledger.map(e=>e.day),...d.sessions.map(e=>e.day),...d.moods.map(e=>e.day),...d.acts.hero,...d.acts.social]);
const fdate=ts=>new Date(ts).toLocaleDateString(undefined,{day:'numeric',month:'short',year:'numeric'});
let xr=7,tl=8;
if(d.bio&&d.bio.startsWith('Digital artist & mindfulness explorer. Recharging daily'))d.bio='';/* old built-in placeholder text, never written by the user */
if(!d.profile)d.profile={};

/* ---- timeline built from real records only (no duplicates: ledger game/mood/post rewards are covered by sessions/moods/posts) ---- */
function events(){
 const E=[];
 d.sessions.forEach(s=>E.push({k:'GAME',ts:s.ts,t:'Completed '+gname(s.game)}));
 d.ledger.forEach(e=>{if(e.id.startsWith('quest:'))E.push({k:'CHALLENGE',ts:e.ts,t:'Challenge completed: '+e.label.replace(/^Completed /,''),x:'+'+e.xp+' XP'});else if(e.id.startsWith('vault:'))E.push({k:'REWARD',ts:e.ts,t:'Reward claimed: '+e.label.replace(/^Unlocked /,''),x:e.pts+' PTS'})});
 d.moods.forEach(m=>E.push({k:'WELLNESS',ts:m.ts,t:'Mood check-in: '+m.mood}));
 d.posts.forEach(p=>E.push({k:'COMMUNITY',ts:p.ts,t:'Shared a community post'}));
 (d.log||[]).forEach(l=>E.push({k:({ach:'ACHIEVEMENT',avatar:'AVATAR',goal:'GOAL',level:'LEVEL'})[l.t]||'EVENT',ts:l.ts,t:l.label}));
 return E.sort((a,b)=>b.ts-a.ts);
}
function recap(){
 const w=days(7),inW=x=>w.includes(x),lg=d.log||[];
 const games=d.sessions.filter(s=>inW(s.day)).length,ch=d.ledger.filter(e=>e.id.startsWith('quest:')&&inW(e.day)).length,xp=d.ledger.filter(e=>inW(e.day)).reduce((s,e)=>s+e.xp,0);
 const ach=lg.filter(e=>e.t==='ach'&&inW(PS.day(e.ts))).length,goals=lg.filter(e=>e.t==='goal'&&inW(PS.day(e.ts))).length;
 const well=d.moods.filter(m=>inW(m.day)).length+d.sessions.filter(s=>inW(s.day)&&RELAX.includes(catOf(s.game))).length;
 const items=[['Games played',games],['Challenges completed',ch],['XP earned',fmt(xp)],['Achievements unlocked',ach],['Wellness activities',well],['Goals updated',goals]];
 return items.every(i=>!+String(i[1]).replace(/,/g,''))?'<p class="muted">Nothing recorded in the last 7 days yet. Play a game, log your mood or claim a challenge and your recap will fill in.</p>':`<div class="rc">${items.map(i=>`<div><b class="grad">${i[1]}</b><span>${i[0]}</span></div>`).join('')}</div><p class="muted note" style="margin:10px 0 0">Wellness activities = mood check-ins plus completed games.</p>`;
}
function sync(){const a=av(),u=uname(),S=d.set,ub=BADGES.filter(bu).length,qDone=QUESTS.filter(q=>{const p=q[4]();return p[0]>=p[1]}).length,qCl=QUESTS.filter(q=>PS.has(`quest:${q[0]}:${PS.today}`)).length,playSecs=d.sessions.reduce((s,x)=>s+(x.secs||0),0),L=PlayAvatar.loadout(),rl=PlayAvatar.realm(L.realm),au=PlayAvatar.aura(L.aura);
 const nQ=PS.quests,acts=PS.games+nQ+d.moods.length,pt=playerTitle();
 /* A. identity */
 PlayAvatar.wear($('#bigAvatar'),a.id);$('#bigAvatar').alt=a.name;$('#pidArt').style.setProperty('--c1',rl.c1);$('#pidArt').style.setProperty('--bg',rl.bg);
 $('#pName').textContent='@'+u;$('#pPlayerTitle').textContent=pt[0];$('#pTitleWhy').textContent='Earned: '+pt[1];$('#pHero').textContent=a.name+' - '+a.role+(au?' | '+au.name+' glow':'');$('#pBio').textContent=d.bio||'No biography yet. Use Edit profile to add one.';
 $('#pLvl').textContent=PS.lvl;$('#xpBar').style.width=PS.into/LEVEL_XP*100+'%';$('#xpTxt').textContent=fmt(PS.into)+' / '+fmt(LEVEL_XP)+' XP to Level '+(PS.lvl+1);$('#pPts').textContent=fmt(PS.pts);
 /* B. statistics */
 const ad=activeDays(),wk=days(7);
 $('#pstats').innerHTML=[['Games completed',PS.games,'target','<small class="muted">'+PS.opened+' launched</small>'],['Activities completed',acts,'shield','<small class="muted">games + challenges + check-ins</small>'],['Total XP earned',fmt(PS.xp),'bolt',`<div class="bar mini"><i style="width:${PS.into/LEVEL_XP*100}%"></i></div>`],['Current streak',PS.streak()+' days','heart',`<div class="dots7" aria-label="Active days, last 7">${wk.map(x=>`<i class="${ad.has(x)?'on':''}" title="${x}"></i>`).join('')}</div>`],['Total points',fmt(PS.pts),'star',''],['Achievements unlocked',ub+' / '+BADGES.length,'trophy',`<div class="bar mini"><i style="width:${ub/BADGES.length*100}%"></i></div>`]].map(s=>`<div class="card stat"><img src="${PSB}assets/icons/${s[2]}.svg" alt=""><b>${s[1]}</b>${s[0]}${s[3]}</div>`).join('');
 const none=!PS.xp&&!d.sessions.length&&!d.moods.length&&!d.posts.length;
 $('#emptyNote').innerHTML=none?`<div class="card empty"><h3>Your journey starts here</h3><p class="muted">No activity recorded yet, so every number above is a real zero. Play a game, log your mood or claim a daily challenge and your profile will start to fill in.</p><div class="gr"><a class="btn s" href="${PSB}#featured">Play a game</a><a class="btn o s" href="#wellness">Log your mood</a></div></div>`:'';
 $('#recap').innerHTML=recap();
 $('#xpRange').innerHTML=[7,30].map(n=>`<button class="chip${n===xr?' on':''}" data-xr="${n}">${n===7?'Week':'Month'}</button>`).join('');
 const dx=days(xr);$('#xpBars').className='mbars'+(xr===30?' dense':'');$('#xpBars').innerHTML=bars(dx.map(xpOn),dx,xr);
 const ev=events();$('#timeline').innerHTML=ev.length?ev.slice(0,tl).map(e=>`<div class="tl"><span class="tag k-${e.k.toLowerCase()}">${e.k}</span><div><b>${esc(e.t)}</b><div class="muted">${new Date(e.ts).toLocaleString()}</div></div>${e.x?`<span class="pts">${e.x}</span>`:''}</div>`).join('')+(ev.length>tl?`<button class="btn o s" data-tl style="margin-top:10px">Show more</button>`:tl>8?'<button class="btn o s" data-tl="less" style="margin-top:10px">Show less</button>':''):'<p class="muted">No activity yet. Your games, challenges, achievements, mood check-ins and avatar changes will appear here as they happen.</p>';
 /* C. wellness */
 const d7=days(7),d14=days(14),last=d.moods.filter(m=>m.day===PS.today).pop();
 $('#moodBtns').innerHTML=MOODS.map(m=>`<button data-m="${m[0]}" class="${last&&m[0]===last.mood?'on':''}">${m[1]} ${m[0]}</button>`).join('');$('#moodToday').textContent=last?last.mood:'Not logged yet';
 const sc=(from,to)=>{const s=d.moods.filter(m=>m.day>=from&&m.day<=to).map(m=>m.score);return s.length?s.reduce((x,y)=>x+y,0)/s.length:null},w1=sc(d14[7],d14[13]),w0=sc(d14[0],d14[6]);
 $('#moodSum').textContent=d.moods.length?`${d.moods.length} entr${d.moods.length>1?'ies':'y'} on ${new Set(d.moods.map(m=>m.day)).size} day${new Set(d.moods.map(m=>m.day)).size>1?'s':''}.`+(w1!=null&&w0!=null?` This week's entries average ${Math.round(w1)}/100 on the mood scale vs ${Math.round(w0)}/100 the week before. This only reflects what you chose to log.`:''):'No mood entries yet. Log how you feel on the left to start your history.';
 $('#moodBars').className='mbars dense';$('#moodBars').innerHTML=d14.map((x,i)=>{const m=d.moods.filter(e=>e.day===x).pop(),e=m?MOODS.find(y=>y[0]===m.mood)[1]:'';return `<div title="${x}${m?': '+m.mood:': no entry'}">${e}<i style="height:${m?m.score*.78:0}%"></i>${i%3===0||i===13?x.slice(8):''}</div>`}).join('');
 $('#moodList').innerHTML=d.moods.length?[...d.moods].reverse().slice(0,6).map(m=>`<div class="row"><b>${MOODS.find(y=>y[0]===m.mood)[1]} ${m.mood}</b><span class="pts">${new Date(m.ts).toLocaleString()}</span></div>`).join(''):'';
 $('#wkBars').innerHTML=bars(d7.map(actOn),d7,7);
 const rs=d.sessions.filter(s=>RELAX.includes(catOf(s.game))),per={};rs.forEach(s=>per[s.game]=(per[s.game]||0)+1);const rsec=rs.reduce((s,x)=>s+(x.secs||0),0);
 $('#relax').innerHTML=rs.length?`<div class="kv" style="margin:10px 0"><span>Games completed</span><b>${rs.length}</b><span>Time to complete</span><b>${dur(rsec)}</b><span>Last 7 days</span><b>${rs.filter(s=>d7.includes(s.day)).length} session${rs.filter(s=>d7.includes(s.day)).length===1?'':'s'}</b></div>`+Object.keys(per).sort((x,y)=>per[y]-per[x]).map(g=>bar(esc(gname(g))+' <span class="muted">('+esc(catOf(g))+')</span>',per[g]+' session'+(per[g]>1?'s':''),per[g]/rs.length*100)).join(''):'<p class="muted">No completed games yet. Open the Game Library and finish a game goal to see it here.</p>';
 const d30=days(30),a7=d7.filter(x=>ad.has(x)).length,a30=d30.filter(x=>ad.has(x)).length,m7=new Set(d.moods.map(m=>m.day).filter(x=>d7.includes(x))).size,m30=new Set(d.moods.map(m=>m.day).filter(x=>d30.includes(x))).size;
 $('#wprog').innerHTML=bar('Active days, last 7',a7+' / 7',a7/7*100)+bar('Active days, last 30',a30+' / 30',a30/30*100)+bar('Mood check-in days, last 7',m7+' / 7',m7/7*100)+bar('Mood check-in days, last 30',m30+' / 30',m30/30*100)+`<p class="muted note" style="margin:6px 0 0">These bars show how often you took part, nothing more. They are not a measure of your mental health.</p>`;
 $('#dgSum').textContent=`${qDone} of ${QUESTS.length} completed today, ${QUESTS.length-qDone} remaining (${qCl} claimed).`;
 $('#dgoals').innerHTML=QUESTS.map(q=>{const p=q[4](),dn=p[0]>=p[1],cl=PS.has(`quest:${q[0]}:${PS.today}`);return `<div class="row"><span class="tag${dn?'':' demo'}">${cl?'Claimed':dn?'Ready':'Open'}</span><div><b>${q[1]}</b><div class="muted">${ptxt(q,p)}</div></div></div>`}).join('');
 $('#wgoals').innerHTML=Object.keys(GOALS).map(k=>{const g=GOALS[k],c=d.goals[k],cur=g[2](),done=c.on&&cur>=c.t;return `<div class="card goal${c.on?'':' off'}"><div class="hd"><h3>${g[0]}</h3><span class="${done?'ok':'muted'}">${!c.on?'Not tracking':done?'Completed':'In progress'}</span></div>${bar(g[1],Math.min(cur,c.t)+' / '+c.t,c.on?cur/c.t*100:0)}<div class="gr"><label class="tg" style="padding:0">Track<input type="checkbox" data-g="${k}" ${c.on?'checked':''}></label><label class="tg" style="padding:0">Target<input type="number" min="1" max="${g[3]}" value="${c.t}" data-gt="${k}" aria-label="Target"></label></div></div>`}).join('');
 const mg=d.mygoals||[];
 $('#mygoals').innerHTML=mg.length?mg.map(g=>`<div class="mg${g.done?' done':''}"><div class="mg-h"><b>${esc(g.txt)}</b><span class="${g.done?'ok':'muted'}">${g.done?'Completed'+(g.doneAt?' '+fdate(g.doneAt):''):'In progress'}</span></div><div class="bar"><i style="width:${Math.min(100,g.cur/g.tgt*100)}%"></i></div><div class="mg-f"><span class="muted">${Math.min(g.cur,g.tgt)} / ${g.tgt}</span><span><button class="btn o s" data-gp="${g.id}" ${g.done?'disabled':''} aria-label="Add one to ${esc(g.txt)}">+1</button> <button class="btn o s" data-gd="${g.id}">${g.done?'Reopen':'Mark done'}</button> <button class="btn o s" data-gx="${g.id}" aria-label="Delete goal ${esc(g.txt)}">Delete</button></span></div></div>`).join(''):'<p class="muted">No personal goals yet. Add one above, for example "Take 3 mindful breaks".</p>';
 /* D. achievements */
 const nx=BADGES.filter(b=>!bu(b)).map(b=>({b,p:b[3]()})).sort((x,y)=>y.p[0]/y.p[1]-x.p[0]/x.p[1])[0];
 $('#achSum').innerHTML=`<div class="hd"><h3><span class="grad">${ub} / ${BADGES.length}</span> achievements unlocked</h3><span class="tag">${esc(pt[0])}</span></div>`+(nx?bar('Closest: '+nx.b[0]+' - '+nx.b[1],nx.p[0]+' / '+nx.p[1],nx.p[0]/nx.p[1]*100):'<p class="muted">All achievements unlocked!</p>');
 $('#achGrid').innerHTML=BADGES.map(b=>{const p=b[3](),c=Math.min(p[0],p[1]),u=bu(b),at=(d.achAt||{})[b[0]];return `<div class="card ach ${u?'on':'off'}"><img class="ico" src="${PSB}assets/icons/${b[2]}.svg" alt=""><span class="tag${u?'':' demo'}">${u?'Unlocked':'Locked'}</span><h3>${b[0]}</h3><p class="muted">${b[1]}</p>${u?`<p class="muted note" style="margin:6px 0 0">${at?'Unlocked on '+fdate(at):'Unlocked (date not recorded)'}</p>`:bar('Progress',c+' / '+p[1],c/p[1]*100)}</div>`}).join('');
 const LM=[2,3,5,10,20],XM=[1000,2500,5000,10000],nl=LM.find(m=>m>PS.lvl),nxp=XM.find(m=>m>PS.xp);
 $('#miles').innerHTML=`<div class="grid g2"><div><h3 class="mh">Level milestones</h3><div class="chips">${LM.map(m=>`<span class="tag${PS.lvl>=m?'':' demo'}">${PS.lvl>=m?'&#10003; ':''}Level ${m}</span>`).join('')}</div>${nl?bar('Level '+PS.lvl+' of '+nl,fmt(PS.xp)+' / '+fmt((nl-1)*LEVEL_XP)+' XP',PS.xp/((nl-1)*LEVEL_XP)*100):'<p class="muted">All level milestones reached.</p>'}</div><div><h3 class="mh">XP milestones</h3><div class="chips">${XM.map(m=>`<span class="tag${PS.xp>=m?'':' demo'}">${PS.xp>=m?'&#10003; ':''}${fmt(m)} XP</span>`).join('')}</div>${nxp?bar('Next: '+fmt(nxp)+' XP',fmt(PS.xp)+' / '+fmt(nxp),PS.xp/nxp*100):'<p class="muted">All XP milestones reached.</p>'}</div></div><p class="muted note" style="margin:10px 0 0">Milestones show your progress only. Rewards are earned through the Rewards Vault below.</p>`;
 const unl=VAULT.filter(v=>PS.has('vault:'+v[0]));
 $('#bal').innerHTML='Available balance: <b class="grad">'+fmt(PS.pts)+' PTS</b> | '+unl.length+' / '+VAULT.length+' collected';
 $('#vault').innerHTML=VAULT.map(v=>{const un=PS.has('vault:'+v[0]);return `<div class="card"><img class="ico" src="${PSB}assets/icons/${v[5]}.svg" alt=""><span class="tag">${v[4]}</span><h3 style="margin:8px 0 2px">${v[1]}</h3><p class="muted">Collectible badge | ${fmt(v[3])} PTS</p><button class="btn s" data-v="${v[0]}" ${un?'disabled':''}>${un?'Collected':'Collect'}</button></div>`}).join('');
 $('#unlocked').innerHTML=unl.length?unl.map(v=>`<span class="tag">${v[1]}</span>`).join(''):'<span class="muted">Nothing collected yet. Earn points to collect your first badge.</span>';
 /* settings */
 document.querySelectorAll('[data-s]').forEach(el=>{const v=el.dataset.s.split('.').reduce((o,k)=>o[k],S);if(el.type==='checkbox')el.checked=v;else el.value=v});
 const lt=Math.max(0,...d.ledger.map(e=>e.ts),...d.sessions.map(e=>e.ts),...d.moods.map(e=>e.ts));
 const P=d.profile||{},first=Math.min(...[...d.ledger,...d.sessions,...d.moods].map(e=>e.ts).filter(Boolean),Infinity),nz=v=>v?esc(v):'<span class="muted">Not set</span>';$('#info').innerHTML=[['Username','@'+esc(u)],['Full name',nz(P.name)],['Email',nz(P.email)],['Date of birth',nz(P.dob&&new Date(P.dob+'T00:00').toLocaleDateString(undefined,{day:'numeric',month:'long',year:'numeric'}))],['Gender',nz(P.gender)],['Member since',d.since?fdate(d.since):'<span class="muted">Not set</span>'],['Activity since',isFinite(first)?fdate(first):'<span class="muted">No activity yet</span>'],['Biography',nz(d.bio)]].map(r=>`<span>${r[0]}</span><b>${r[1]}</b>`).join('');
 $('#pubPrev').innerHTML=S.priv.mode==='private'?'<p class="muted">Preview: this profile is private. Others would see nothing.</p>':`<img src="${PlayAvatar.thumb(a.id)}" alt=""><div><b>${S.priv.comm?'@'+esc(u):'Anonymous Voyager'}</b><div class="muted">${a.name} | Level ${PS.lvl}</div>${S.priv.stats?`<div class="muted">${fmt(PS.xp)} XP | ${PS.games} games | ${ub} badges</div>`:''}${S.priv.activity?`<div class="muted">Last active: ${lt?new Date(lt).toLocaleDateString():'no activity yet'}</div>`:''}<div class="muted note" style="margin:4px 0 0">Preview only: PlaySphere has no public profile pages yet. The leaderboard shows your username, hero, level, points and XP.</div></div>`}
sync();['avatarchange','avatarremote','psupdate','visibilitychange'].forEach(e=>document.addEventListener(e,sync));
let act='';
const goalLog=txt=>{(d.log=d.log||[]).push({t:'goal',label:txt,ts:PS.now()});if(d.log.length>300)d.log.splice(0,d.log.length-300)};
document.addEventListener('click',async e=>{const t=e.target,m=t.closest('[data-m]'),v=t.closest('[data-v]'),x=t.closest('[data-xr]'),a=t.closest('[data-act]'),gp=t.closest('[data-gp]'),gd=t.closest('[data-gd]'),gx=t.closest('[data-gx]'),tg=t.closest('[data-tl]');
 if(m){const y=MOODS.find(y=>y[0]===m.dataset.m),f=await PS.logMood(y[0],y[2]);if(f!==undefined)toast(f?'+50 Wellness XP for checking in':'Mood updated. Daily check-in XP was already claimed today.',f?'xp':'')}
 if(v){const it=VAULT.find(y=>y[0]==v.dataset.v);v.disabled=true;const r=await PS.spend('vault:'+it[0],'Unlocked '+it[1],it[3]);if(r===undefined)sync();else if(r)toast(it[1]+' badge added to your collection!','xp');else toast(PS.has('vault:'+it[0])?'Already in your collection.':'Not enough points yet. Play games and claim quests!')}
 if(x){xr=+x.dataset.xr;sync()}
 if(tg){tl=tg.dataset.tl==='less'?8:tl+12;sync()}
 const G=id=>(d.mygoals||[]).find(g=>g.id==id);
 if(gp){const g=G(gp.dataset.gp);if(g&&!g.done){g.cur=Math.min(g.tgt,g.cur+1);if(g.cur>=g.tgt){g.done=true;g.doneAt=PS.now();goalLog('Completed goal: '+g.txt);toast('Goal completed: '+g.txt);celebrate()}else goalLog('Updated goal: '+g.txt+' ('+g.cur+'/'+g.tgt+')');PS.save();PS.fire()}}
 if(gd){const g=G(gd.dataset.gd);if(g){g.done=!g.done;if(g.done){g.cur=g.tgt;g.doneAt=PS.now();goalLog('Completed goal: '+g.txt);celebrate()}else{g.doneAt=0;g.cur=Math.min(g.cur,g.tgt-1);goalLog('Reopened goal: '+g.txt)}PS.save();PS.fire()}}
 if(gx){d.mygoals=(d.mygoals||[]).filter(g=>g.id!=gx.dataset.gx);PS.save();PS.fire()}
 if(a){act=a.dataset.act;$('#cTitle').textContent=act==='reset'?'Reset all progress?':'Clear activity history?';$('#cText').textContent=act==='reset'?'This erases your XP, points, level, quests, game sessions, mood history, posts, achievements and collected badges. Your avatar looks, personal goals and profile details are kept. It cannot be undone.':'This removes mood history, play sessions, posts, comments, likes and the activity timeline. Your XP, points, level, achievements, collected badges and personal goals are kept.';$('#confirmDlg').showModal()}
 if(t.id==='cNo')$('#confirmDlg').close();
 if(t.id==='cYes'){t.disabled=true;const ok=await(act==='reset'?PS.resetAll():PS.clearHistory());t.disabled=false;$('#confirmDlg').close();if(ok)toast(act==='reset'?'Progress reset.':'Activity history cleared.')}});
document.addEventListener('submit',e=>{if(e.target.id!=='goalForm')return;e.preventDefault();const tx=$('#goalTxt').value.trim().slice(0,60),tgt=Math.max(1,Math.min(99,Math.round(+$('#goalTgt').value)||1));if(!tx)return;(d.mygoals=d.mygoals||[]).unshift({id:PS.now(),txt:tx,tgt,cur:0,done:false,ts:PS.now()});goalLog('Set a new goal: '+tx);$('#goalTxt').value='';PS.save();PS.fire()});
document.addEventListener('change',e=>{const el=e.target,k=el.dataset;
 if(k.s){const p=k.s.split('.'),l=p.pop();p.reduce((o,y)=>o[y],d.set)[l]=el.type==='checkbox'?el.checked:el.value;if(k.s==='theme'||k.s==='reduce')applyTheme(k.s==='theme');PS.save();PS.fire()}
 if(k.g){d.goals[k.g].on=el.checked;PS.save();sync()}
 if(k.gt){d.goals[k.gt].t=Math.max(1,Math.min(+el.max,Math.round(+el.value)||1));PS.save();sync()}});
const dl=$('#editDlg');document.querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>{$('#nameIn').value=uname();$('#nameIn').setCustomValidity('');$('#dobIn').min='1900-01-01';$('#dobIn').max=PS.today;$('#bioIn').value=d.bio;const P=d.profile||{};$('#fnIn').value=P.name||'';$('#emIn').value=PSA.user.email;eErr({});$('#dobIn').value=P.dob||'';$('#gnIn').value=P.gender||'';dl.showModal()});$('#cancelBtn').onclick=()=>dl.close();$('#nameIn').addEventListener('input',e=>e.target.setCustomValidity(''));
const eErr=(f,box='#editForm')=>document.querySelectorAll(box+' .ferr').forEach(x=>x.textContent=f[x.dataset.for]||'');
$('#editForm').onsubmit=async e=>{e.preventDefault();const nm=$('#nameIn'),v=nm.value.trim().slice(0,16);if(!v){nm.setCustomValidity('Please enter a username.');nm.reportValidity();return}const b=$('#editForm [type=submit]');b.disabled=true;eErr({});
 try{const r=await PSA.call('profile.save',{username:v,bio:$('#bioIn').value,name:$('#fnIn').value,dob:$('#dobIn').value,gender:$('#gnIn').value});PSA.user.name=r.username;document.querySelectorAll('.acct .un').forEach(x=>x.textContent=r.username);PSA.take(r.state);dl.close();toast('Profile saved.')}
 catch(x){eErr(x.fields||{username:x.message})}finally{b.disabled=false}};
/* change password */
const pw=$('#pwDlg');$('#pwBtn').onclick=()=>{$('#pwForm').reset();eErr({},'#pwForm');pw.showModal()};$('#pwNo').onclick=()=>pw.close();
$('#pwForm').onsubmit=async e=>{e.preventDefault();const f=$('#pwForm'),b=f.querySelector('[type=submit]');b.disabled=true;eErr({},'#pwForm');
 try{await PSA.changePassword(Object.fromEntries(new FormData(f)));pw.close();f.reset();const first=$('#pwBtn').hasAttribute('data-first');toast(first?'Password saved. You can now also log in with it.':'Password changed. Other devices were logged out.');if(first)setTimeout(()=>location.reload(),1500)}catch(x){eErr(x.fields||{confirm:x.message},'#pwForm')}finally{b.disabled=false}};
/* ===== guest progress found in this browser: offered, never forced, once per account ===== */
const plural=(n,w)=>n?fmt(n)+' '+w+(n===1?'':'s'):'';
async function offer(){const box=$('#importBox');if(d.imported||!PSA.guest.found||ls.raw('ps_guest_skip:'+PSA.user.key)){box.hidden=true;return}
 let s;try{s=(await PSA.guest.send('import.preview')).summary}catch(x){box.hidden=true;return}
 const what=[plural(s.games,'completed game'),plural(s.moods,'mood check-in'),plural(s.achievements,'achievement'),plural(s.badges,'badge'),plural(s.saves,'saved game'),plural(s.looks,'hero look')].filter(Boolean);
 if(!what.length&&!s.xp){box.hidden=true;return}
 box.hidden=false;box.innerHTML=`<h3>Add your guest progress to this account?</h3><p>This browser holds progress from playing as a guest: <b>${fmt(s.xp)} XP and ${fmt(s.points)} points</b>${what.length?', '+what.join(', '):''}.</p><ul class="muted"><li>PlaySphere checks every record and calculates XP and points again.${s.skipped?' '+plural(s.skipped,'record')+' cannot be confirmed and will be left out.':''}</li><li>It counts for your own level, points and achievements, but not for the leaderboard or the level that other players see.</li><li>This works once. Only add it if this progress is yours.</li><li>Saves and choices you already have in your account are kept.</li></ul><div class="gr"><button class="btn s" type="button" id="impYes">Add to my account</button><button class="btn o s" type="button" id="impNo">No, thanks</button></div>`;
 $('#impNo').onclick=()=>{ls.set('ps_guest_skip:'+PSA.user.key,1);box.hidden=true;toast('Your guest progress stays in this browser. You can still add it in Settings, Account & Data.')};
 $('#impYes').onclick=async e=>{e.target.disabled=true;try{const r=await PSA.guest.move();box.hidden=true;toast(`Guest progress added: ${fmt(r.xp)} XP and ${fmt(r.points)} points.`)}catch(x){e.target.disabled=false;toast(x.message)}}}
offer();const ib=$('#impBtn');const ibShow=()=>ib.hidden=d.imported||!PSA.guest.found;ibShow();document.addEventListener('psupdate',ibShow);
ib.onclick=()=>{try{localStorage.removeItem('ps_guest_skip:'+PSA.user.key)}catch(e){}location.hash='overview';offer()};
/* ===== routing: Overview / Wellness / Achievements / Avatar tabs, Settings as its own view ===== */
const VIEWS={overview:['My PlaySphere','Your journey, your growth, your identity.'],wellness:['Wellness Journey','Your mood, relaxation and goals, as you actually recorded them.'],achievements:['Achievements & Collection','Badges, milestones and your Rewards Vault.'],avatar:['Avatar Studio','Choose your hero. Choose your complete character design. Save your appearance.'],settings:['Settings','Notifications, privacy, appearance and your data.']},ALIAS={'':'overview',dash:'overview',stats:'overview',hero:'avatar',progress:'wellness',goals:'wellness',rewards:'achievements','vault-s':'achievements',account:'settings'};
function route(){const h=decodeURIComponent(location.hash.slice(1)),v=VIEWS[h]?h:(ALIAS[h]||'overview');
 document.querySelectorAll('.view').forEach(x=>{x.hidden=x.dataset.view!==v});document.body.dataset.view=v;
 $('#pTitle').textContent=VIEWS[v][0];$('#pSub').textContent=VIEWS[v][1];const st=v==='settings';$('#backBtn').hidden=!st;$('#ptabsRow').hidden=st;$('#crumbTxt').textContent=st?'Profile / Settings':'';document.title=VIEWS[v][0]+' | PlaySphere';
 document.querySelectorAll('#ptabs a').forEach(a=>{const on=a.dataset.tab===v;a.classList.toggle('on',on);if(on)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');if(on){const n=$('#ptabs');n.scrollLeft=a.offsetLeft-n.offsetLeft-(n.clientWidth-a.offsetWidth)/2}});
 if(h==='account')document.querySelector('[data-st=acct]').click();
 const t=(h==='goals'||h==='vault-s')&&document.getElementById(h);t?t.scrollIntoView({behavior:'instant'}):scrollTo({top:0,behavior:'instant'});
 }
addEventListener('hashchange',route);addEventListener('popstate',route);
document.addEventListener('click',e=>{const a=e.target.closest(`a[href="${PSB}profile"]`);if(a&&location.hash&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&!e.altKey){e.preventDefault();history.pushState(null,'',PSB+'profile');route()}
 const st=e.target.closest('[data-st]');if(st){document.querySelectorAll('[data-st]').forEach(b=>b.classList.toggle('on',b===st));document.querySelectorAll('.spanel').forEach(p=>p.hidden=p.dataset.p!==st.dataset.st)}});
route();addEventListener('load',()=>{if(!['#goals','#vault-s'].includes(location.hash))setTimeout(()=>scrollTo({top:0,behavior:'instant'}),30)});})();
