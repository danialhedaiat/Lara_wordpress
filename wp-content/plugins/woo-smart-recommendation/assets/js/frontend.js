document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('.wsr-layout-carousel').forEach(w=>{
    const t=w.querySelector('.wsr-track'),p=w.querySelector('.wsr-prev'),n=w.querySelector('.wsr-next');
    if(!t)return;
    const step=()=>{const c=t.querySelector('.wsr-card');return c?c.getBoundingClientRect().width+parseFloat(getComputedStyle(t).gap||0):280};
    const direction=getComputedStyle(t).direction==='rtl'?-1:1;
    const move=d=>{t.scrollBy({left:direction*d*step(),behavior:'smooth'});};
    n&&n.addEventListener('click',()=>move(1));
    p&&p.addEventListener('click',()=>move(-1));
    const ms=parseInt(w.dataset.autoplay||'0',10);
    if(ms>0){let timer=setInterval(()=>move(1),ms);w.addEventListener('mouseenter',()=>clearInterval(timer));w.addEventListener('mouseleave',()=>{clearInterval(timer);timer=setInterval(()=>move(1),ms)});}
  });
});
