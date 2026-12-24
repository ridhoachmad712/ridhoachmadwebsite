const pick=s=>document.querySelector(s);
const drawer=pick('#drawer'),rail=pick('#rail'),shade=pick('#shade');
if(drawer){
 const mobile=matchMedia('(max-width:960px)');
 function toggle(open){
   rail.classList.toggle('open',open);rail.inert=mobile.matches&&!open;
   drawer.setAttribute('aria-expanded',String(open));shade.hidden=!open;
   pick('main').inert=open;
   if(open)rail.querySelector('a').focus();
 }
 toggle(false);drawer.onclick=()=>toggle(shade.hidden);
 shade.onclick=()=>{toggle(false);drawer.focus()};
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!shade.hidden)shade.click()});
 mobile.onchange=()=>toggle(false);
}
const results=pick('#results');
if(results){
 const rows=Array.from(results.children),search=pick('#query'),category=pick('#category'),sort=pick('#sort');
 const size=10;let page=0;
 function update(){
  const q=search.value.toLowerCase().trim();
  let filtered=rows.filter(el=>(!category?.value||category.value===el.dataset.topic)&&(el.dataset.search+' '+el.dataset.title).toLowerCase().includes(q));
  filtered.sort((a,b)=>sort.value==='name'?a.dataset.title.localeCompare(b.dataset.title,'id'):(a.dataset.date-b.dataset.date)*(sort.value==='old'?1:-1));
  const start=page*size,end=Math.min(filtered.length,start+size);
  results.replaceChildren(...filtered.slice(start,end));
  pick('#empty').hidden=!!filtered.length;
  pick('#total').textContent=filtered.length?(start+1)+'–'+end+' dari '+filtered.length+' konten':'0 konten';
  pick('#prev').disabled=page===0;pick('#next').disabled=end>=filtered.length;
 }
 for(const control of [search,category,sort])if(control)control.oninput=()=>{page=0;update()};
 if(pick('#clear'))pick('#clear').onclick=()=>{search.value='';if(category)category.value='';page=0;update();search.focus()};
 for(const [id,delta] of [['#prev',-1],['#next',1]])pick(id).onclick=()=>{page+=delta;update();pick('.library').scrollIntoView()};
 update();
}
if(pick('.langpick')){
 const tabs=document.querySelectorAll('[data-language]');
 function activate(lang){
   for(const t of tabs){const selected=t.dataset.language===lang;
    t.setAttribute('aria-pressed',String(selected));
    pick('#block-'+t.dataset.language).hidden=!selected;
   }
 }
 tabs.forEach(t=>t.onclick=()=>activate(t.dataset.language));
 activate(!pick('#text-id').value&&pick('#text-en').value?'en':'id');
}
for(const details of document.querySelectorAll('.slot-controls')){
 const form=details.closest('form');
 if(location.hash==='#'+form.id)details.open=true;
 form.querySelector('.checker').onclick=()=>{details.open=!details.open};
 details.ontoggle=()=>{if(details.open){form.scrollIntoView({block:'nearest'})}};
}

const topic=pick('select[name=topic]');
if(topic)topic.addEventListener('change',()=>{if(topic.value==='research')pick('#sources').open=true});
pick('#editor')?.addEventListener('input',()=>pick('#unsaved').textContent='Belum disimpan');
const labelsearch=pick('#labelsearch');
if(labelsearch){
 const sets=[...document.querySelectorAll('.setting')];
 function filterLabels(){
 const q=labelsearch.value.toLowerCase().trim();
 let n=0;
 sets.forEach(el=>{
 const match=[el.textContent,...Array.from(el.querySelectorAll('input'),it=>it.value)].join(' ').toLowerCase().includes(q);
 el.hidden=!match;if(match)n++;
 });
 pick('#matches').textContent=n+' dari '+sets.length+' hasil';
 }
 filterLabels();labelsearch.oninput=filterLabels;
 labelsearch.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()};
 labelsearch.addEventListener('input',e=>e.stopPropagation());
 labelsearch.form.addEventListener('invalid',()=>{labelsearch.value='';filterLabels()},true);
}
const groups=document.querySelectorAll('[data-part]');
groups.forEach(button=>button.onclick=()=>{
 groups.forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
 for(const slot of document.querySelectorAll('.slot')){
 const n=Number(slot.id.slice(3)),group=n>=22?'pages':n>=1&&n<=6?'hero':(n>=7&&n<=9)||(n>=12&&n<=14)?'covers':n>=15?'extra':'profile';
 slot.hidden=button.dataset.part!=='all'&&group!==button.dataset.part&&!(button.dataset.part==='pages'&&(n===10||n===11));
 }
});
