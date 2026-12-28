/* Login and Register pages */
(()=>{
const f=$('#authForm'),btn=f.querySelector('[type=submit]'),msg=$('#authMsg'),join=f.dataset.mode==='register',label=btn.textContent;
const say=(t,ok)=>{msg.textContent=t;msg.className='authmsg'+(t?ok?' good':' bad':'')};
if(PSA.on){location.replace(PSA.next());return}
if(!PSA.ready){say('Accounts are not available on this server right now. You can still play as a guest.');btn.disabled=true}
document.querySelectorAll('[data-other]').forEach(a=>{const n=new URLSearchParams(location.search).get('next');if(n)a.href+='?next='+encodeURIComponent(n)});
const err=(k,t)=>{const i=f.elements[k],e=$('#e-'+k);if(!i||!e)return;e.textContent=t||'';t?i.setAttribute('aria-invalid','true'):i.removeAttribute('aria-invalid')};
f.addEventListener('input',e=>{err(e.target.name);if(msg.classList.contains('bad'))say('')});
/* quick hints before sending; the server checks everything again */
const local=d=>{const e={};if(join){
  if(!/^[A-Za-z0-9][A-Za-z0-9._-]{1,14}[A-Za-z0-9]$/.test(d.username))e.username='Use 3 to 16 letters, numbers, dots, dashes or underscores. Start and end with a letter or number.';
  if(!/^\S+@\S+\.\S+$/.test(d.email))e.email='Please enter a valid email address.';
  if(d.password.length<8)e.password='Use at least 8 characters.';if(d.confirm!==d.password)e.confirm='The two passwords are not the same.'}
 else{if(!d.login)e.login='Enter your username or email.';if(!d.password)e.password='Enter your password.'}return e};
const show=e=>{const k=Object.keys(e);[...f.elements].forEach(i=>i.name&&err(i.name,e[i.name]));if(k.length)f.elements[k[0]].focus();return k.length};
f.addEventListener('submit',async e=>{e.preventDefault();if(btn.disabled)return;
 const d=Object.fromEntries(new FormData(f));for(const k of['username','email','login'])if(k in d)d[k]=d[k].trim();
 if(show(local(d))){say('Please check the marked fields.');return}
 /* a browser may fill in a password saved for another site on the same address, e.g. another project on localhost */
 let auto=false;try{auto=!join&&f.elements.password.matches(':autofill')}catch(x){}
 btn.disabled=true;btn.textContent=join?'Creating your account…':'Logging in…';say('');
 try{await PSA.enter(join?'auth.register':'auth.login',d);say(join?'Welcome to PlaySphere! Opening your dashboard…':'Welcome back! One moment…',true);location.replace(PSA.next())}
 catch(x){btn.disabled=false;btn.textContent=label;if(x.fields)show(x.fields);else f.elements.password.value='';say(x.message+(auto&&x.code==='bad_login'?' Your browser filled in these details. Please type the ones of your PlaySphere account.':''))}});
f.addEventListener('click',e=>{const b=e.target.closest('[data-eye]');if(!b)return;const i=f.elements[b.dataset.eye],on=i.type==='password';i.type=on?'text':'password';b.textContent=on?'Hide':'Show';b.setAttribute('aria-pressed',on)});
})();
