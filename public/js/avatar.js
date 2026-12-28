/* PlaySphere avatar core: the character collection and the saved choice. Loaded on every page.
   Every character is one complete painting (outfit, hair, colours and weapon included), so there is nothing to assemble.
   Saved: ps_avatar = the chosen character id; PS.d.looks[id] = its glow (aura) and backdrop (realm), inside the existing ps_state2 record. */
const AV_CATS=[
 {id:'armor',name:'Armor',accent:'#c9a24a'},
 {id:'archer',name:'Archer',accent:'#4ade80'},
 {id:'assassin',name:'Assassin',accent:'#f43f5e'},
 {id:'mystic',name:'Mystic',accent:'#a78bfa'},
 {id:'norse',name:'Norse',accent:'#f59e0b'},
 {id:'priest',name:'Priest',accent:'#fcd34d'}
];
/* The collection, in gallery order: [id, name, role, category, g (voice only), description, design of].
   Art: assets/avatars/characters/<id>.webp (864x1152) + thumbs/<id>.webp. The id is the saved value: never rename it.
   Source file of every character, and the files left out: docs/character-collection.md */
const AVATARS=[
 ['brakk','Brakk','Steel Knight','armor','m','White and silver star-engraved plate with a pale blue cape.'],
 ['armor-m2','Dragonsteel Knight','Sword Knight','armor','m','Spiked black armour, a torn red cape and a glowing red blade.','Brakk'],
 ['armor-m3','Golden Knight','Sword Knight','armor','m','Engraved golden plate over a deep blue tabard.','Brakk'],
 ['armor-m4','Amethyst Knight','Sword Knight','armor','m','Steel plate lit by violet runes, with a deep purple cape.','Brakk'],
 ['armor-m5','Lion Sentinel','Shield Knight','armor','m','A plumed helm and a sturdy shield with a golden lion.'],
 ['armor-f1','Amethyst Guardian','Shield Knight','armor','f','Steel plate lit by violet runes, with a crystal-set shield.'],
 ['armor-f2','Golden Lioness','Shield Knight','armor','f','Gilded lion armour with a royal blue crest and cape.'],
 ['armor-f3','Dragon Guardian','Shield Knight','armor','f','Horned black armour and a shield bearing a dragon.'],
 ['armor-f4','Star Guardian','Shield Knight','armor','f','Silver star-engraved plate with a pale blue plume.'],
 ['seraphine','Seraphine','Elven Archer','archer','f','Silver-haired and quiet, in forest green with a carved bow.'],
 ['solaris','Solaris','Forest Ranger','archer','m','A hooded ranger in leaf green and worn leather.'],
 ['archer-m3','Frost Ranger','Hooded Ranger','archer','m','An ice-blue hooded ranger with a frost-carved bow.'],
 ['nyx','Nyx','Shadow Assassin','assassin','f','A dark hood, a violet scarf and two curved blades.'],
 ['zerox','Zero-X','Night Blade','assassin','m','Weathered dark leather with a violet-lined coat.'],
 ['assassin-f2','Moonsteel Rogue','Masked Rogue','assassin','f','Silver plate and crescent clasps under a midnight blue hood.'],
 ['assassin-f3','Crimson Rogue','Masked Rogue','assassin','f','A red hood and mask, twin blades and a grappling hook.'],
 ['assassin-m4','Crimson Blade','Masked Rogue','assassin','m','A red scarf and half mask with a weathered crimson coat.'],
 ['assassin-m5','Moonsteel Blade','Masked Rogue','assassin','m','Bright silver plate with a midnight blue scarf and mask.'],
 ['ignis','Ignis','Flame Mage','mystic','m','A crimson coat stitched with flame and a burning staff.'],
 ['kaelthor','Kaelthor','Nature Druid','mystic','f','Leaf-carved leather, a ragged green cloak and a living staff.'],
 ['mirae','Mirae','Crystal Mage','mystic','f','Deep blue robes and a branching staff of blue crystal.'],
 ['sylwen','Sylwen','Radiant Cleric','mystic','m','White and gold vestments with a softly shining staff.'],
 ['mystic-1','Phoenix Mage','Fire Mage','mystic','m','Phoenix-crested gold armour and a staff of living flame.'],
 ['mystic-2','Sunfire Mage','Fire Mage','mystic','m','Winged shoulders, spell scrolls and a blazing sun staff.'],
 ['mystic-10','Dawn Mage','Light Mage','mystic','m','White robes and silver-gold plate with a starlit staff.'],
 ['mystic-11','Sun Regent','Light Mage','mystic','m','A tall golden crown over white and navy ceremonial robes.'],
 ['mystic-13','Emerald Warden','Forest Mage','mystic','f','A leaf circlet, bronze plate and a branching crystal staff.'],
 ['mystic-14','Autumn Regent','Forest Mage','mystic','f','An amber crown and russet robes with a sun-shaped staff.'],
 ['mystic-16','Crescent Mage','Crystal Mage','mystic','f','A crescent tiara, blue robes and a tall crystal staff.'],
 ['mystic-17','Moonlit Regent','Crystal Mage','mystic','f','A star crown and a staff that cradles the moon.'],
 ['draven','Draven Ash','Axe Berserker','norse','m','Dark furs, scarred leather and a long-handled axe.'],
 ['norse-2','Frost Viking','Axe Warrior','norse','m','Snowy furs, steel plate and an axe with glowing runes.'],
 ['norse-3','Wolf Viking','Axe Warrior','norse','m','Spiked shoulders, a wolf buckle and a worn red kilt.'],
 ['norse-4','Storm Viking','Axe Warrior','norse','m','Blue furs and a lightning-marked axe held ready.'],
 ['norse-5','Golden Viking','Axe Warrior','norse','m','Gold knotwork armour with a carved drinking horn.'],
 ['vexa','Vexa','Light Priestess','priest','f','Ivory robes, small golden wings and a bright star orb.'],
 ['priest-1','Lavender Priestess','Orb Priestess','priest','f','Lavender robes with winged shoulders and a soft star orb.'],
 ['priest-2','Evening Priestess','Orb Priestess','priest','f','A simple white capelet over a midnight blue gown.'],
 ['priest-4','Golden Priestess','Orb Priestess','priest','f','Golden wings and flowing sleeves beside a radiant sun orb.'],
 ['priest-5','Ice Priestess','Orb Priestess','priest','f','Silver plate and pale blue robes with an icy orb.']
].map(([id,name,role,cat,g,desc,of])=>({id,name,role,cat,g,desc,of:of||''}));
/* a saved hero that has no new artwork of its own opens this character instead */
const AV_ALIAS={aurelia:'armor-f4'},AV_DEFAULT='brakk';
/* Backdrops. c1/c2 = accent colours, bg = dark tone, heroes = who starts with it. */
const AV_REALMS=[
 {id:'radiant',name:'Radiant Realm',tag:'Golden light, sacred pillars and celestial dust',c1:'#ffd36b',c2:'#fff4c2',bg:'#1c1535',heroes:['sylwen','vexa']},
 {id:'nature',name:'Nature Realm',tag:'Ancient forest, glowing plants and drifting leaves',c1:'#4ade80',c2:'#bef264',bg:'#0b2018',heroes:['kaelthor','solaris']},
 {id:'shadow',name:'Shadow Realm',tag:'Violet mist, dark crystals and a restless portal',c1:'#a855f7',c2:'#e879f9',bg:'#140a26',heroes:['nyx','zerox']},
 {id:'arcane',name:'Arcane Realm',tag:'Floating sigils, arcane circles, flame and crystal',c1:'#38bdf8',c2:'#fb923c',bg:'#0c1534',heroes:['ignis','mirae']},
 {id:'warrior',name:'Warrior Realm',tag:'Ancient battlefield, stone and forge sparks',c1:'#f97316',c2:'#fde68a',bg:'#1d1411',heroes:['brakk','draven']},
 {id:'grove',name:'Mystic Grove',tag:'Enchanted woods, glowing flowers and floating lights',c1:'#f0abfc',c2:'#86efac',bg:'#0f1c26',heroes:['seraphine']}
];
/* saved as realm:'none' when the user removes the backdrop */
const AV_NOREALM={id:'none',name:'No Backdrop',tag:'A plain, soft background',c1:'#8fc3a0',c2:'#f4ecd2',bg:'#1b3327',heroes:[]};
/* starting backdrop of a new character, by category */
const AV_CAT_REALM={armor:'warrior',archer:'nature',assassin:'shadow',mystic:'arcane',norse:'warrior',priest:'radiant'};
const avRealmOk=id=>id==='none'||AV_REALMS.some(r=>r.id===id);
const AV_AURAS=[
 {id:'radiant',name:'Radiant',c:'#ffd24a',c2:'#fff7cc',fx:'sparkle'},
 {id:'shadow',name:'Shadow',c:'#7c3aed',c2:'#2a1450',fx:'smoke'},
 {id:'nature',name:'Nature',c:'#4ade80',c2:'#bef264',fx:'leaf'},
 {id:'arcane',name:'Arcane',c:'#818cf8',c2:'#22d3ee',fx:'glyph'},
 {id:'flame',name:'Flame',c:'#fb923c',c2:'#fde047',fx:'ember'},
 {id:'crystal',name:'Crystal',c:'#67e8f9',c2:'#e0f2fe',fx:'shard'},
 {id:'celestial',name:'Celestial',c:'#c4b5fd',c2:'#fef9c3',fx:'star'},
 {id:'lightning',name:'Lightning',c:'#60a5fa',c2:'#f0f9ff',fx:'bolt'},
 {id:'frost',name:'Frost',c:'#bae6fd',c2:'#ffffff',fx:'snow'},
 {id:'royal',name:'Royal',c:'#f5c451',c2:'#8b5cf6',fx:'gem'}
];
const PlayAvatar={
 cats:AV_CATS,realms:AV_REALMS,auras:AV_AURAS,heroes:AVATARS,
 cat:id=>AV_CATS.find(c=>c.id===id),
 has:id=>AVATARS.some(a=>a.id===id),
 char:id=>AVATARS.find(a=>a.id===(AV_ALIAS[id]||id))||AVATARS.find(a=>a.id===AV_DEFAULT),
 realm:id=>id==='none'?AV_NOREALM:AV_REALMS.find(r=>r.id===id)||AV_REALMS[0],
 aura:id=>AV_AURAS.find(a=>a.id===id)||null,
 realmOf(id){const r=AV_REALMS.find(r=>r.heroes.includes(id));return r?r.id:AV_CAT_REALM[this.char(id).cat]||AV_REALMS[0].id},
 get(){try{return this.char(PSA.on?PS.d.hero:localStorage.getItem('ps_avatar')).id}catch(e){return AV_DEFAULT}},
 src:id=>`${PSB}assets/avatars/characters/${PlayAvatar.char(id).id}.webp`,
 thumb:id=>`${PSB}assets/avatars/characters/thumbs/${PlayAvatar.char(id).id}.webp`,
 wear(img,id){img.src=this.src(id)},
 /* the stored record of one character: its own, else one saved under an old id, else the older single loadout */
 record(id){try{const L=PS.d.looks||{},old=Object.keys(AV_ALIAS).filter(k=>AV_ALIAS[k]===id),o=PS.d.loadout;return L[id]||L[old.find(k=>L[k])]||(o&&(o.char===id||old.includes(o.char))?o:null)}catch(e){return null}},
 /* saved glow and backdrop of one character. Colours and gear from the earlier Studio stay in the record but are not used. */
 look(id){const ch=this.char(id),raw=this.record(ch.id)||{};
  return {cat:ch.cat,char:ch.id,gender:ch.g,equip:{},aura:this.aura(raw.aura)?raw.aura:'',realm:avRealmOk(raw.realm)?raw.realm:this.realmOf(ch.id)}},
 loadout(){return this.look(this.get())},
 /* the single save path: makes this character the active one, with its glow and backdrop.
    Tells whether it was really stored: true or false for a guest, a promise of it with an account. */
 save(id,opts){opts=opts||{};const ch=this.char(id),old=this.record(ch.id)||{},prev=this.look(ch.id),was=this.get();
  const aura=this.aura(opts.aura)?opts.aura:'',realm=avRealmOk(opts.realm)?opts.realm:this.realmOf(ch.id);
  if(PSA.on)return PSA.run('avatar.save',{hero:ch.id,aura,realm}).then(r=>{if(r)document.dispatchEvent(new CustomEvent('avatarchange',{detail:ch.id}));return!!r});
  try{PS.d.looks=PS.d.looks||{};PS.d.looks[ch.id]={equip:old.equip||{},aura,realm,ts:Date.now()};
   try{localStorage.setItem('ps_avatar',ch.id)}catch(e){}
   PS.d.loadout={cat:ch.cat,char:ch.id,gender:ch.g,equip:old.equip||{},aura,ts:Date.now()};
   if(was!==ch.id||prev.aura!==aura||prev.realm!==realm){const lg=PS.d.log=PS.d.log||[];lg.push({t:'avatar',label:(was!==ch.id?'Chose '+ch.name:'Updated '+ch.name)+(aura?' with the '+this.aura(aura).name+' glow':''),ts:Date.now()});if(lg.length>300)lg.splice(0,lg.length-300)}
   PS.save()}catch(e){}
  document.dispatchEvent(new CustomEvent('avatarchange',{detail:ch.id}));
  try{return this.get()===ch.id&&JSON.parse(localStorage.getItem('ps_state2')).looks[ch.id].ts===PS.d.looks[ch.id].ts}catch(e){return false}},
 set(id){return this.save(id,this.look(id))}
};
/* keep other tabs in sync */
addEventListener('storage',e=>{if(!PSA.on&&(e.key==='ps_avatar'||e.key==='ps_state2'))document.dispatchEvent(new CustomEvent('avatarremote'))});
