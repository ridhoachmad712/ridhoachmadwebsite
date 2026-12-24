(()=>{
const $=s=>document.querySelector(s),hub=$('#media-hub'),dialog=$('#library-picker'),info=$('#media-info'),meta=$('#metadata'),grid=$('#tiles'),pick=$('#browse-files'),search=$('#find-file'),used=$('#used'),sort=$('#order-files')
const csrf=$('meta[name=csrf-token]').content,limit=18
let files=[],kind='all',page=0,current=null,choose=null,locked=false,dirty=false
const typeOf=f=>f.kind==='image'?'Gambar':'Video'
const size=n=>n<1048576?Math.ceil(n/1024)+' KB':(n/1048576).toFixed(1)+' MB'
function el(tag,text,cls){const n=document.createElement(tag);if(text!=null)n.textContent=text;if(cls)n.className=cls;return n}
function message(text,error=false){$('#feedback').classList.toggle('error',error);$('#feedback').textContent=text}
async function api(url,options={}){
 const r=await fetch(url,{...options,headers:{Accept:'application/json','X-CSRF-TOKEN':csrf,...options.headers}})
 if(!r.ok){const data=await r.json().catch(()=>({}));throw Error(Object.values(data.errors||{}).flat().join(' ')||'Permintaan gagal. Periksa sesi dan ukuran berkas.')}
 return r.json()
}
function preview(f,large){
 const node=el(f.kind==='video'?'video':'img')
 if(f.kind==='video'){node.preload='metadata';node.controls=large;node.playsInline=true}
 else{node.alt=large?f.alt||f.title:'';node.loading='lazy'}
 node.src=f.src
 return node
}
function canLeave(){return !locked&&(!dirty||confirm('Abaikan perubahan pada detail media?'))}
function closeInfo(){dirty=false;current=null;info.hidden=true;$('#file-preview').replaceChildren();grid.querySelectorAll('button').forEach(t=>t.setAttribute('aria-pressed','false'))}
function show(f){
 if(!canLeave())return
 closeInfo();current=f;info.hidden=false
 grid.querySelector('[data-file="'+f.id+'"]')?.setAttribute('aria-pressed','true')
 $('#file-preview').append(preview(f,true))
 $('#filename').textContent=f.filename
 $('#file-facts').textContent=[typeOf(f),f.dimensions,size(f.bytes),f.date+' WITA'].filter(Boolean).join(' · ')
 for(const name of ['title','alt','caption'])meta.elements[name].value=f[name]||''
 $('#image-alt').hidden=f.kind!=='image'
 $('#download').href=f.src;$('#download').download=f.filename
 $('#archive-file').textContent=f.archived?'Pulihkan dari arsip':'Arsipkan'
 $('#archive-file').hidden=meta.hidden=!!dialog
 $('#use-file').hidden=!dialog
 $('#use-file').textContent='Gunakan '+typeOf(f).toLowerCase()
 const refs=$('#references');refs.replaceChildren(el('strong',f.usage.length?'Digunakan di':'Belum digunakan'))
 for(const ref of f.usage){const a=el('a',ref.label);a.href=ref.url;a.target='_blank';a.append(el('small',ref.where+' · '+ref.state));refs.append(a)}
 if(matchMedia('(max-width:800px)').matches||info.getBoundingClientRect().top<0)info.scrollIntoView({block:'start'})
}
function render(){
 const q=search.value.trim().toLowerCase()
 const list=files.filter(f=>(kind==='archive'?f.archived:!f.archived&&(kind==='all'||kind===f.kind))&&(!used.value||(used.value==='used')===!!f.usage.length)&&[f.filename,f.title,f.alt,f.caption,...f.usage.map(u=>u.label)].join(' ').toLowerCase().includes(q))
 if(sort.value==='old')list.reverse()
 if(sort.value==='title')list.sort((a,b)=>a.title.localeCompare(b.title,'id'))
 if(sort.value==='big')list.sort((a,b)=>b.bytes-a.bytes)
 hub.querySelectorAll('[data-type]').forEach(btn=>{btn.hidden=!!dialog&&btn.dataset.type!==kind;btn.setAttribute('aria-pressed',String(btn.dataset.type===kind))})
 page=Math.max(0,Math.min(page,Math.ceil(list.length/limit)-1))
 const start=page*limit,end=Math.min(list.length,start+limit)
 grid.replaceChildren()
 for(const f of list.slice(start,end)){
  const btn=el('button',null,'tile');btn.type='button';btn.dataset.file=f.id;btn.setAttribute('aria-pressed',String(current?.id===f.id));btn.title=f.title
  const box=el('span',null,'picture');box.append(preview(f,false),el('em',(f.kind==='video'?'▶ ':'')+f.filename.split('.').pop().toUpperCase().slice(0,5)))
  btn.append(box,el('strong',f.title),el('small',size(f.bytes)+' · '+(f.usage.length?f.usage.length+' penggunaan':'Belum dipakai')))
  btn.onclick=()=>show(f);grid.append(btn)
 }
 $('#file-pages').hidden=!list.length;$('#older').disabled=!page;$('#newer').disabled=end===list.length;$('#amount').textContent=(start+1)+'–'+end+' dari '+list.length+' berkas'
 $('#blank').hidden=!!list.length
 const filtered=q||used.value||kind==='archive'
 $('#blank h3').textContent=filtered?'Tidak ada hasil':'Belum ada '+(kind==='image'?'gambar':kind==='video'?'video':'media')
 $('#blank p').textContent=filtered?'Coba kata kunci atau filter lain.':'Tarik berkas ke sini atau unggah dari perangkat.'
 $('#blank button').textContent=filtered?'Atur ulang filter':'Pilih berkas'
 $('#blank button').onclick=()=>{if(filtered){search.value=used.value='';if(!dialog)kind='all';render()}else pick.click()}
}
async function load(){
 message('Memuat pustaka…')
 try{files=await api('/cms/library');message('');render()}catch(e){message(e.message,true)}
}
function reset(){if(!dirty)closeInfo();page=0;render()}
hub.querySelectorAll('[data-type]').forEach(b=>b.onclick=()=>{kind=b.dataset.type;reset()})
for(const control of [used,sort,search])control.oninput=reset
$('#older').onclick=()=>{page--;render();grid.scrollIntoView()}
$('#newer').onclick=()=>{page++;render();grid.scrollIntoView()}
$('#dismiss').onclick=()=>{if(canLeave())closeInfo()}
meta.oninput=()=>dirty=true
async function save(archive){
 if(locked||!current)return
 const f=current,data={...Object.fromEntries(new FormData(meta)),archived:archive}
 locked=true
 try{
  await api('/cms/library/'+f.id,{method:'PATCH',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)})
  const moved=!!f.archived!==archive
  Object.assign(f,data);dirty=false;if(moved)closeInfo();render()
  message(moved?(archive?'Berkas diarsipkan. Konten yang sudah memakainya tetap tampil.':'Berkas dipulihkan.'):'Detail media tersimpan.')
 }catch(e){message(e.message,true)}
 finally{locked=false}
}
meta.onsubmit=e=>{e.preventDefault();save(!!current.archived)}
$('#archive-file').onclick=()=>{if(meta.reportValidity()&&(current.archived||confirm('Arsipkan berkas ini? Artikel yang sudah memakainya tetap tampil.')))save(!current.archived)}
$('#browse').onclick=()=>pick.click()
async function upload(added){
 if(!added.length||!canLeave())return
 closeInfo();locked=true;$('#browse').disabled=true
 const errors=[];let ok=0,last
 for(const file of added){
  const type=file.type.startsWith('image/')?'image':'video'
  if((dialog&&type!==kind)||!['image/jpeg','image/png','image/webp','video/mp4','video/webm'].includes(file.type)||file.size>(type==='image'?8:64)*1048576){errors.push(file.name+' — tipe atau ukuran tidak sesuai');continue}
  const body=new FormData();body.append('file',file);body.append('kind',type)
  message('Mengunggah '+file.name+'…')
  try{last=(await api('/cms/article-media',{method:'POST',body})).src;ok++}catch(e){errors.push(file.name+' — '+e.message)}
 }
 locked=false;$('#browse').disabled=false;pick.value=''
 if(!dialog)kind='all';search.value=used.value='';sort.value='new';page=0
 await load();message([ok+' berkas berhasil diunggah.',...errors].join('\n'),!!errors.length)
 const f=files.find(it=>it.src===last);if(f)show(f)
}
pick.onchange=()=>upload([...pick.files])
const drop=hub.querySelector('.dropmsg')
hub.ondragover=e=>{if(e.dataTransfer.types.includes('Files')){e.preventDefault();drop.hidden=false}}
hub.ondragleave=e=>{if(!hub.contains(e.relatedTarget))drop.hidden=true}
hub.ondrop=e=>{e.preventDefault();drop.hidden=true;upload([...e.dataTransfer.files])}
if(dialog){
 window.chooseAsset=(type,callback)=>{
  choose=callback;kind=type;page=0;search.value=used.value='';closeInfo();grid.replaceChildren()
  pick.accept=kind==='video'?'video/webm,video/mp4':'image/jpeg,image/webp,image/png'
  $('#media-summary').textContent=kind==='video'?'Pilih video MP4 atau WebM hingga 64 MB.':'Pilih gambar JPG, PNG atau WebP hingga 8 MB.'
  dialog.showModal();dialog.scrollTop=0;load()
 }
 dialog.oncancel=e=>{if(locked)e.preventDefault()}
 dialog.onclose=()=>{closeInfo();grid.replaceChildren()}
 $('#exit-library').onclick=()=>{if(!locked)dialog.close()}
 $('#use-file').onclick=()=>{if(current){choose(current);dialog.close()}}
 const cover=$('#choose-cover')
 if(cover){
  const form=$('#editor'),fields=form.elements
  cover.onclick=()=>window.chooseAsset('image',f=>{
   let opt=fields.cover.querySelector('[value=library]')
   if(!opt){opt=new Option('','library');fields.cover.add(opt)}
   opt.textContent='Pustaka · '+f.title;opt.disabled=false;fields.library_id.value=f.id;fields.cover.value='library';fields.image.value=''
   $('#current').hidden=true;const img=preview(f,true);img.className='cover';$('#selected').replaceChildren(img)
   fields.cover.dispatchEvent(new Event('input',{bubbles:true}))
  })
  function clear(){fields.cover.querySelector('[value=library]')?.remove();fields.library_id.value=''}
  fields.cover.addEventListener('change',clear);fields.image.addEventListener('change',clear)
 }
}else{
 window.addEventListener('beforeunload',e=>{if(dirty||locked){e.preventDefault();e.returnValue=true}})
 $('#media-summary').textContent='JPG, PNG, WebP hingga 8 MB · MP4 dan WebM hingga 64 MB'
 load()
}
})()