/* The one shared top bar, menu and footer of all pages. Change them here only.
   Each page loads this file at the top of <body>; PSLayout.footer() at the bottom places the footer. */
(()=>{
const me=(window.PS_BOOT||{}).user||null,safe=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const NAV=`<nav>
<div class="wrap">
<a class="logo" href="${PSB}">
<img src="${PSB}assets/icons/logo.svg" alt="">
<b class="grad">PLAYSPHERE</b>
</a>
<div class="links">
<a href="${PSB}">Home</a>
<a href="${PSB}games">Games</a>
<a href="${PSB}learn">Play &amp; Learn</a>
<a href="${PSB}about">About</a>
<a href="${PSB}community">Community</a>
<a href="${PSB}profile">Profile</a>
</div>
<div class="navr">
${me?`<div class="acct"><a class="un" href="${PSB}profile" title="Open your profile">${safe(me.name)}</a><button class="btn o s" type="button" data-logout>Log out</button></div>`:`<div class="acct"><a class="btn o s" href="${PSB}login">Login</a><a class="btn s" href="${PSB}register">Register</a></div>`}
<button id="themeBtn" class="tbtn" type="button" aria-label="Toggle theme">
</button>
<a class="navprof" href="${PSB}profile" aria-label="Open your profile">
<img id="navAvatar" alt="Your hero">
</a>
<button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="menu">&#9776;</button>
</div>
</div>
</nav>
<div class="menu-ov" id="menuOv">
</div>
<aside class="menu" id="menu" aria-hidden="true" aria-label="Site menu">
<button class="mx" id="menuX" aria-label="Close menu">&times;</button>
<div class="mt1 grad">EXPLORE UNIVERSE</div>
<p class="muted">
<i>Relax. Play. Recharge.</i>
</p>
<div class="mg">${me?`SIGNED IN AS ${safe(me.name)}`:"ACCOUNT"}</div>
${me?`<button class="ml" type="button" data-logout>
<img class="mi" src="${PSB}assets/icons/shield.svg" alt="">Log out</button>`:`<a href="${PSB}login" data-f="login">
<img class="mi" src="${PSB}assets/icons/shield.svg" alt="">Login</a>
<a href="${PSB}register" data-f="register">
<img class="mi" src="${PSB}assets/icons/users.svg" alt="">Register</a>`}
<div class="mg">CORE SANCTUARY</div>
<a href="${PSB}" data-f="home">
<img class="mi" src="${PSB}assets/icons/star.svg" alt="">Home Sanctuary</a>
<a href="${PSB}about" data-f="about">
<img class="mi" src="${PSB}assets/icons/heart.svg" alt="">About PlaySphere</a>
<a href="${PSB}profile" data-f="profile">
<img class="mi" src="${PSB}assets/icons/target.svg" alt="">Personal Dashboard</a>
<div class="mg">GAMING &amp; WELLNESS PORTALS</div>
<a href="${PSB}games" data-f="games">
<img class="mi" src="${PSB}assets/icons/bolt.svg" alt="">Game Library</a>
<a href="${PSB}learn" data-f="learn">
<img class="mi" src="${PSB}assets/icons/target.svg" alt="">Play &amp; Learn</a>
<a href="${PSB}community#leaderboard" data-f="community" data-sec="leaderboard">
<img class="mi" src="${PSB}assets/icons/trophy.svg" alt="">Leaderboard</a>
<a href="${PSB}community" data-f="community">
<img class="mi" src="${PSB}assets/icons/users.svg" alt="">Community</a>
<a href="${PSB}articles" data-f="articles">
<img class="mi" src="${PSB}assets/icons/heart.svg" alt="">Wellness Articles</a>
<a href="${PSB}#challenges-s" data-f="home" data-sec="challenges-s">
<img class="mi" src="${PSB}assets/icons/bolt.svg" alt="">Daily Challenges</a>
<a href="${PSB}profile#vault-s" data-f="profile" data-sec="vault-s">
<img class="mi" src="${PSB}assets/icons/star.svg" alt="">Rewards Vault</a>
<a href="${PSB}about#contact" data-f="about" data-sec="contact">
<img class="mi" src="${PSB}assets/icons/shield.svg" alt="">Contact Us</a>
${window.PS_ADMIN?`<div class="mg">ADMINISTRATION</div>
<a href="${safe(PS_ADMIN)}">
<img class="mi" src="${PSB}assets/icons/shield-check.svg" alt=""><span>Admin Login<small>Access the administration panel</small></span></a>`:""}
</aside>`;
const FOOTER=`<footer>
<div class="wrap">
<div>
<a class="logo" href="${PSB}">
<img src="${PSB}assets/icons/logo.svg" alt="">
<b class="grad">PLAYSPHERE</b>
</a>
<p class="muted">Relax. Play. Recharge. Transforming everyday stress management into an immersive, rewarding digital wellness universe.</p>
</div>
<div>
<b>Explore</b>
<a href="${PSB}">Home</a>
<a href="${PSB}games">Games</a>
<a href="${PSB}about">About</a>
<a href="${PSB}community">Community</a>
<a href="${PSB}profile">Profile</a>
</div>
<div>
<b>Play</b>
<a href="${PSB}#featured">Featured games</a>
<a href="${PSB}learn">Play &amp; Learn</a>
<a href="${PSB}#challenges-s">Challenges</a>
<a href="${PSB}community#leaderboard">Leaderboard</a>
</div>
<small>&copy; 2026 PlaySphere Digital Wellness Ltd. All rights reserved. All characters and artwork are original.</small>
</div>
</footer>`;
const page=location.pathname.slice(PSB.length);
const place=(html,at)=>at.insertAdjacentHTML('beforebegin',html.replace(/>\n</g,'><'));
const mark=box=>box.querySelectorAll('a[href="'+PSB+page+'"]').forEach(a=>{if(!a.closest('.logo,.navprof')){a.classList.add('on');a.setAttribute('aria-current','page')}});
const here=document.currentScript;
place('<a class="skip" href="#main">Skip to content</a>'+NAV,here);
mark(document.querySelector('.links'));
document.querySelector('.skip').addEventListener('click',e=>{e.preventDefault();const m=document.getElementById('main');m.focus();m.scrollIntoView()});
window.PSLayout={footer(){place(FOOTER,document.currentScript);mark(document.querySelector('footer'))}};
})();
