(()=>{const R=(k,l)=>`https://loremflickr.com/900/700/${k}?lock=${l||1}`;
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target)}}),{threshold:.15});
window.fx=(root=document)=>{
root.querySelectorAll('img[data-k]:not([data-d])').forEach(i=>{i.dataset.d=1;i.classList.add('ld');const s=[i.dataset.s,R(i.dataset.k,i.dataset.l)].filter(Boolean);let n=0;
i.onload=()=>i.classList.add('in');i.onerror=()=>{if(++n<s.length)i.src=s[n];else{const E={bread:'🥖',bakery:'🥐',croissant:'🥐',pastry:'🍰',meal:'🍲',soup:'🍲',fruit:'🍎',vegetables:'🥕',cheese:'🧀',fish:'🐟',juice:'🧃',market:'🛒',food:'🍽️'};if(i.closest('.disc,.ph,.gal figure,.th,.banner')){const e=document.createElement('span');e.className='emo';e.textContent=E[i.dataset.k]||'🍽️';i.replaceWith(e)}else i.remove()}};i.src=s[0]});
root.querySelectorAll('.rv:not([data-o])').forEach(e=>{e.dataset.o=1;io.observe(e)})};
document.addEventListener('mousemove',e=>{document.querySelectorAll('.ring').forEach(r=>{const b=r.getBoundingClientRect(),x=(e.clientX-b.left)/b.width-.5,y=(e.clientY-b.top)/b.height-.5;r.style.transform=`rotateY(${x*10}deg) rotateX(${-y*10}deg)`})});
})();
