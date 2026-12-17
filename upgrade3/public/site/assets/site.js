const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const API='/api';
const SYM=`<svg width="0" height="0" style="position:absolute"><defs>
<symbol id="bread" viewBox="0 0 100 100"><path d="M12 58c0-20 16-34 38-34s38 14 38 34c0 8-4 14-10 14H22c-6 0-10-6-10-14z" fill="#d98a2b"/><path d="M30 38l8 14M48 32l8 18M66 38l8 14" stroke="#f5c36b" stroke-width="6" stroke-linecap="round"/><rect x="22" y="70" width="56" height="8" rx="4" fill="#b2661a"/></symbol>
<symbol id="lemon" viewBox="0 0 100 100"><ellipse cx="50" cy="54" rx="38" ry="28" fill="#ffd23f" transform="rotate(-18 50 54)"/><path d="M82 34c6-2 10-6 10-6" stroke="#8a6d00" stroke-width="5" stroke-linecap="round"/><path d="M30 46c6-8 16-12 26-12" stroke="#fff4b0" stroke-width="5" stroke-linecap="round" fill="none"/></symbol>
<symbol id="tomato" viewBox="0 0 100 100"><circle cx="50" cy="56" r="36" fill="#e8503a"/><path d="M50 22l-10 10 10-2 10 2z M50 22c-4-8-12-10-18-8 4 6 10 8 18 8zM50 22c4-8 12-10 18-8-4 6-10 8-18 8z" fill="#2fa862"/><path d="M28 56c0-10 6-18 14-20" stroke="#ff9a88" stroke-width="5" stroke-linecap="round" fill="none"/></symbol>
<symbol id="croissant" viewBox="0 0 100 100"><path d="M8 62c4-24 22-38 42-38s38 14 42 38c-8 6-16-2-22-4-6 8-14 10-20 10s-14-2-20-10c-6 2-14 10-22 4z" fill="#e4a04a"/><path d="M36 30l8 30M50 26v36M64 30l-8 30" stroke="#b86f1d" stroke-width="4" stroke-linecap="round"/></symbol>
<symbol id="basket" viewBox="0 0 100 100"><path d="M22 44c0-20 56-20 56 0" stroke="#8a5a2b" stroke-width="6" fill="none"/><path d="M10 44h80l-8 40H18z" fill="#c68642"/><path d="M30 44l4 40M50 44v40M70 44l-4 40" stroke="#8a5a2b" stroke-width="4"/></symbol></defs></svg>`;
const ic=n=>`<svg><use href="#${n}"/></svg>`;
const NAV=[['/site/#comment','Comment ça marche'],['/site/#pour-qui','Pour qui'],['/site/info.html#faq','FAQ'],['/site/contact.html','Contact']];
document.body.insertAdjacentHTML('afterbegin',SYM+`<header class="top"><div class="w"><a class="logo" href="/site/"><svg width="30" height="30" viewBox="0 0 30 30"><circle cx="15" cy="15" r="11" fill="none" stroke="#2fa862" stroke-width="4" stroke-dasharray="52 17"/><circle cx="24" cy="9" r="3.5" fill="#ffb81f"/></svg>Food<span>Loop</span></a>
<nav class="menu" id="menu" aria-label="Navigation">${NAV.map(n=>`<a href="${n[0]}">${n[1]}</a>`).join('')}<a id="lg" href="/site/login.html">Connexion</a><a id="lo" class="hide" href="#">Déconnexion</a></nav>
<a id="su" class="btn sm" href="/site/signup.html" style="margin-left:8px">Créer un compte</a><button class="burger" aria-label="Menu" id="bg">☰</button></div></header>`);
document.body.insertAdjacentHTML('beforeend',`<footer><div class="w"><div><a class="logo" href="/site/">Food<span>Loop</span></a><p style="margin-top:12px;max-width:26em">Anti-gaspillage alimentaire en Tunisie. Les invendus des commerçants, récupérés par ceux qui en ont besoin.</p></div>
<div><b style="color:#fff">Plateforme</b><a href="/site/#comment">Comment ça marche</a><a href="/site/signup.html">Créer un compte</a><a href="/site/login.html">Connexion</a></div>
<div><b style="color:#fff">Aide</b><a href="/site/info.html#faq">FAQ</a><a href="/site/contact.html">Nous contacter</a><a href="/api-docs.html">Documentation API</a></div>
<div><b style="color:#fff">Légal</b><a href="/site/info.html#apropos">À propos</a><a href="/site/info.html#confidentialite">Confidentialité</a><a href="/site/info.html#conditions">Conditions d'utilisation</a></div>
<p class="copy">© ${new Date().getFullYear()} FoodLoop. Tous droits réservés.</p></div></footer>`);
$('#bg').onclick=()=>$('#menu').classList.toggle('on');
(async()=>{const t=localStorage.getItem('fl_token');if(!t)return;const lg=$('#lg'),su=$('#su'),lo=$('#lo');
const on=n=>{lg.textContent='👤 '+n;lg.href='/espace/';su.textContent='Mon espace';su.href='/espace/';lo.classList.remove('hide')},off=()=>{localStorage.removeItem('fl_token');localStorage.removeItem('fl_name');lg.textContent='Connexion';lg.href='/site/login.html';su.textContent='Créer un compte';su.href='/site/signup.html';lo.classList.add('hide')};
lo.onclick=e=>{e.preventDefault();off();location.href='/site/'};on(localStorage.getItem('fl_name')||'Mon espace');
try{const r=await fetch(API+'/me',{headers:{Authorization:'Bearer '+t}});if(r.status===401)return off();const m=await r.json();const n=(m.nom||'').split(' ')[0];localStorage.setItem('fl_name',n);on(n)}catch(e){}})();
$$('[data-ic]').forEach(e=>e.innerHTML=ic(e.dataset.ic)+(e.innerHTML||''));

const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;io.unobserve(e.target);const el=e.target,to=+el.dataset.to,t0=performance.now();
const f=t=>{const p=Math.min(1,(t-t0)/1400);el.textContent=Math.round(to*(1-Math.pow(1-p,3))).toLocaleString('fr-FR');p<1&&requestAnimationFrame(f)};requestAnimationFrame(f)}));
$$('[data-to]').forEach(e=>io.observe(e));
const msg=(f,t,k)=>{const m=$('.msg',f);m.className='msg '+k;m.textContent=t};
async function post(p,body,tk){const r=await fetch(API+p,{method:'POST',headers:{'Content-Type':'application/json',...(tk?{Authorization:'Bearer '+tk}:{})},body:JSON.stringify(body)});const d=await r.json().catch(()=>({}));
if(!r.ok){const v=d.violations?(Array.isArray(d.violations)?d.violations.map(x=>x.message||x):Object.values(d.violations)).join(' '):'';throw new Error(v||d.error||d.message||(r.status===401?'Email ou mot de passe incorrect.':'Erreur '+r.status))}return d}
const busy=(f,on)=>{const b=$('button[type=submit]',f);b.disabled=on;b.dataset.t=b.dataset.t||b.textContent;b.textContent=on?'Un instant…':b.dataset.t};
const fd=f=>Object.fromEntries(new FormData(f));
const L=$('#login');if(L)L.onsubmit=async e=>{e.preventDefault();busy(L,1);try{const d=await post('/auth/login',fd(L));localStorage.removeItem('fl_name');localStorage.setItem('fl_token',d.token);
const r=await fetch(API+'/admin/users?limit=1',{headers:{Authorization:'Bearer '+d.token}});if(r.ok){location.href='/dashboard/';return}
location.href='/espace/';return}catch(x){msg(L,x.message,'err')}busy(L,0)};
const FP=$('#forgot');if(FP){FP.onsubmit=async e=>{e.preventDefault();busy(FP,1);try{await post('/auth/forgot-password',{email:fd(FP).email});$('#rs').classList.remove('hide');msg(FP,'Si un compte correspond, un code à 6 chiffres vient d\'être envoyé.','ok')}catch(x){msg(FP,x.message,'err')}busy(FP,0)};
const RS=$('#rs');RS.onsubmit=async e=>{e.preventDefault();busy(RS,1);try{await post('/auth/reset-password',{...fd(RS),email:FP.email.value});msg(RS,'Mot de passe modifié. Vous pouvez vous connecter.','ok');setTimeout(()=>location.href='/site/login.html',1800)}catch(x){msg(RS,x.message,'err')}busy(RS,0)}}
const S=$('#signup');if(S){const sync=()=>{const p=S.profil.value;$$('[data-p]',S).forEach(e=>{const on=e.dataset.p.split(' ').includes(p);e.classList.toggle('hide',!on);$$('input,select',e).forEach(i=>i.disabled=!on)});$('#nl').firstChild.textContent=p==='client'?'Nom complet':'Nom du responsable'};
$$('[name=profil]',S).forEach(r=>r.onchange=sync);sync();
S.onsubmit=async e=>{e.preventDefault();busy(S,1);const b=fd(S);b.consentementRgpd=S.consentementRgpd.checked;Object.keys(b).forEach(k=>b[k]===''&&delete b[k]);
try{const d=await post('/auth/register',b);localStorage.removeItem('fl_name');localStorage.setItem('fl_token',d.token);location.href='/espace/'}catch(x){msg(S,x.message,'err')}busy(S,0)}}
const C=$('#contact');if(C)C.onsubmit=async e=>{e.preventDefault();busy(C,1);try{await post('/contact',fd(C));C.reset();msg(C,'Message envoyé. Nous répondons sous 48 h ouvrées.','ok')}catch(x){msg(C,x.message,'err')}busy(C,0)};

$$('.side').forEach(e=>e.insertAdjacentHTML('afterbegin','<img class="sbg" data-k="vegetables" data-l="21" alt="">'));window.fx&&fx();
if((L||S)&&localStorage.getItem('fl_token'))location.replace('/espace/');
