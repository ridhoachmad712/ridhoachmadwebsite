const motion=document.querySelector('#motion');
if(motion){
    const os=matchMedia('(prefers-reduced-motion: reduce)');
    let off=false;
    try{off=localStorage.ridhoPause==='yes'}catch{}
    function sync(){
        motion.hidden=os.matches;
        document.body.classList.toggle('still',off||os.matches);
        motion.textContent=off?'▶  '+motion.dataset.start:'Ⅱ  '+motion.dataset.stop;
    }
    motion.onclick=()=>{off=!off;sync();try{localStorage.ridhoPause=off?'yes':'no'}catch{}};
    os.addEventListener('change',sync);sync();
}
const progress=document.querySelector('#progress');
if(progress&&document.querySelector('.prose')){
    function update(){
        const end=document.querySelector('.prose').getBoundingClientRect().bottom+scrollY-innerHeight;
        progress.style.transform='scaleX('+(end>0?Math.min(1,scrollY/end):1)+')';
    }
    window.addEventListener('scroll',update,{passive:true});window.addEventListener('resize',update);
    new ResizeObserver(update).observe(document.body);update();
}
    const size=document.querySelector('#size'),copy=document.querySelector('#copy');
    if(size)size.onclick=()=>size.setAttribute('aria-pressed',document.querySelector('.prose').classList.toggle('large'));
if(copy){
    const label=copy.textContent;
    copy.onclick=async()=>{try{await navigator.clipboard.writeText(location.href);copy.textContent=copy.dataset.ok;setTimeout(()=>copy.textContent=label,2000)}catch{prompt(label,location.href)}};
}
if(location.hash==='#search')document.querySelector('.archive-search input[type=search]')?.focus();