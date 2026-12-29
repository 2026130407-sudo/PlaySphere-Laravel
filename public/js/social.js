/* Buttons and forms of the login with Google, Facebook and Apple: show that something happens, and send nothing twice */
(()=>{
const busy=(el,t)=>{el.classList.add('busy');el.setAttribute('aria-busy','true');const s=el.querySelector('span')||el;s.textContent=t};
document.addEventListener('click',e=>{const a=e.target.closest('[data-social]');if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.button)return;
 if(document.querySelector('[data-social].busy')){e.preventDefault();return}
 const s=a.querySelector('span'),was=s.textContent;busy(a,'Opening '+was.split(' ').pop()+'…');
 setTimeout(()=>{a.classList.remove('busy');a.removeAttribute('aria-busy');s.textContent=was},15000)}); // the provider did not answer: try again
document.addEventListener('submit',e=>{const f=e.target;if(!f.dataset.once)return;if(f.dataset.sent){e.preventDefault();return}
 f.dataset.sent=1;const b=f.querySelector('[type=submit]');busy(b,f.dataset.once)});
})();
