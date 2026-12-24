import { Editor, Node } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import TextAlign from '@tiptap/extension-text-align'
import Image from '@tiptap/extension-image'

const $=s=>document.querySelector(s), form=$('#editor'), modal=$('#insert'), box=$('#insert-form'), fields=box.elements
const prefix='<!--studio-rich-v1-->', token=form.elements._token.value
const icon={
 undo:'M8 4L3 9l5 5M3 9h11a6 6 0 0 1 0 12h-3',
 redo:'M16 4l5 5-5 5M21 9H10a6 6 0 0 0 0 12h3',
 bulletList:'M8 5h13M8 12h13M8 19h13M3 5h1M3 12h1M3 19h1',
 orderedList:'M9 5h12M9 12h12M9 19h12M2 4l2-1v5M2 8h4M2 14q4-2 3 1l-3 4h4',
 image:'M3 3h18v18H3zM3 17l5-5 4 4 4-6 5 6M9 8a1 1 0 1 0-2 0 1 1 0 1 0 2 0',
 video:'M2 5h14v14H2zM16 10l6-4v12l-6-4',
 link:'M10 14l4-4M8 10l-3 3a4 4 0 0 0 6 6l3-3M16 14l3-3a4 4 0 0 0-6-6l-3 3',
 left:'M3 5h18M3 10h12M3 15h18M3 20h12',center:'M3 5h18M6 10h12M3 15h18M6 20h12',right:'M3 5h18M9 10h12M3 15h18M9 20h12'
}
const Media=Node.create({
 name:'media',group:'block',atom:true,draggable:true,
 addAttributes(){return Object.fromEntries(['src','kind','caption','alt','size'].map(k=>[k,{default:'',parseHTML:el=>el.getAttribute('data-'+k)||''}]))},
 parseHTML(){return [{tag:'figure[data-kind]'}]},
 renderHTML({node}){return ['figure',Object.fromEntries(Object.entries(node.attrs).map(([k,v])=>['data-'+k,v]))]},
 addNodeView(){return ({node,editor,getPos})=>{
  const dom=document.createElement('figure'),a=node.attrs;
  dom.dataset.size=a.size;dom.dataset.kind=a.kind
  if(['image','video'].includes(a.kind)&&/^(https:\/\/|\/article-media\/)/.test(a.src)){
   const media=document.createElement(a.kind==='image'?'img':'video');media.src=a.src;media.alt=a.alt;media.preload='metadata';dom.append(media)
  }else{const badge=document.createElement('div');badge.className='embed';badge.textContent='▶  '+(a.kind==='youtube'?'YouTube':'Vimeo')+' · '+a.src;dom.append(badge)}
  if(a.caption){const c=document.createElement('figcaption');c.textContent=a.caption;dom.append(c)}
  dom.addEventListener('click',()=>{editor.commands.setNodeSelection(getPos());openInsert(editor,a.kind==='image'?'image':'video',a)})
  return {dom}
 }}
})
let active,mode,editing,selected,loading=false
function openInsert(ed,kind,attrs=null){
 active=ed;mode=kind;$('#chosen-name').textContent='';box.reset();$('#problem').textContent=''
 const link=kind==='link'
 if(link&&ed.isActive('link')){ed.commands.extendMarkRange('link');attrs=ed.getAttributes('link')}
 editing=!!attrs
 const {from,to}=ed.state.selection
 selected=ed.state.doc.textBetween(from,to,' ')
 $('#insert-title').textContent=(editing?'Sunting ':'Sisipkan ')+({image:'gambar',video:'video',link:'tautan'})[kind]
 $('#media-options').hidden=$('#figure-options').hidden=link
 $('#link-options').hidden=!link;$('#alt-label').hidden=kind!=='image'
 $('#url-label').textContent=link?'Alamat tautan':kind==='image'?'Atau URL gambar HTTPS':'Atau URL YouTube, Vimeo, MP4, WebM'
 fields.upload.accept=kind==='image'?'image/png,image/jpeg,image/webp':'video/mp4,video/webm'
 $('#restrictions').textContent=kind==='image'?'JPG, PNG, WebP · Maks. 8 MB':'MP4, WebM · Maks. 64 MB'
 fields.url.value=link?attrs?.href||'':attrs?.kind==='youtube'?'https://youtu.be/'+attrs.src:attrs?.kind==='vimeo'?'https://vimeo.com/'+attrs.src:attrs?.src||''
 fields.label.value=link?selected:'';fields.newtab.checked=attrs?.target==='_blank'
 fields.caption.value=attrs?.caption||'';fields.alternative.value=attrs?.alt||'';fields.size.value=attrs?.size||'wide'
 $('#remove').hidden=!editing;box.querySelector('[type=submit]').textContent=editing?'Perbarui':'Sisipkan'
 modal.showModal();if(link)fields.url.focus()
}
modal.querySelectorAll('[data-close]').forEach(btn=>btn.onclick=()=>{if(!loading)modal.close()})
$('#choose-library').onclick=()=>window.chooseAsset(mode,item=>{
 fields.upload.value='';fields.url.value=item.src;fields.alternative.value=item.alt||'';fields.caption.value=item.caption||'';
 $('#chosen-name').textContent=item.title;
})
fields.upload.addEventListener('change',()=>{if(fields.upload.files.length){fields.url.value='';$('#chosen-name').textContent=''}})
fields.url.addEventListener('input',()=>{fields.upload.value='';$('#chosen-name').textContent=''})
modal.oncancel=e=>{if(loading)e.preventDefault()}
$('#remove').onclick=()=>{
 modal.close();const chain=active.chain().focus()
 if(mode==='link')chain.unsetLink().run();else chain.deleteSelection().run()
}
function interpret(src){
 if(!src.startsWith('https://'))throw Error('Gunakan tautan HTTPS atau unggah berkas.')
 const u=new URL(src),host=u.hostname.replace(/^(www\.|m\.)/,'')
 if(mode==='image')return {kind:'image',src}
 if(['youtube.com','youtu.be','youtube-nocookie.com'].includes(host)){
 const id=host==='youtu.be'?u.pathname.split('/')[1]:u.searchParams.get('v')||u.pathname.match(/^\/(?:shorts|embed|live)\/([\w-]+)/)?.[1]
 if(id&&/^[\w-]{11}$/.test(id))return {kind:'youtube',src:id}
 }
 if(['vimeo.com','player.vimeo.com'].includes(host)&&/^\/(?:video\/)?\d{4,15}\/?$/.test(u.pathname))return {kind:'vimeo',src:u.pathname.split('/').filter(Boolean).pop()}
 if(/\.(mp4|webm)$/i.test(u.pathname))return {kind:'video',src}
 throw Error('Masukkan URL video YouTube, Vimeo, MP4 atau WebM.')
}
box.onsubmit=async e=>{
 e.preventDefault();if(loading)return
 const ed=active,url=fields.url.value.trim(),button=box.querySelector('[type=submit]'),label=button.textContent
 try{
 if(mode==='link'){
 if(!/^(https?:\/\/[^\s]+|mailto:[^@\s]+@[^@\s]+\.[^@\s]+|\/(?!\/)[a-z0-9_?&=./#%-]*)$/i.test(url))throw Error('Gunakan URL HTTP, HTTPS, mailto: atau jalur situs seperti /id/about.')
 if(/^http/i.test(url))new URL(url)
 const text=fields.label.value.trim()||url
 if(selected&&text===selected)ed.chain().setLink({href:url,target:fields.newtab.checked?'_blank':null}).setTextSelection(ed.state.selection.to).run()
 else ed.commands.insertContent({type:'text',text,marks:[{type:'link',attrs:{href:url,target:fields.newtab.checked?'_blank':null}}]})
 ed.commands.unsetMark('link')
 }else{
 let media;const file=fields.upload.files[0]
 if(file){
 if(file.size>(mode==='image'?8:64)*1024*1024)throw Error('Ukuran berkas melampaui batas.')
 const data=new FormData();data.append('file',file);data.append('kind',mode)
 loading=true;button.disabled=true;button.textContent='Mengunggah…'
 const res=await fetch('/cms/article-media',{method:'POST',headers:{'X-CSRF-TOKEN':token,Accept:'application/json'},body:data})
 if(!res.ok)throw Error('Unggahan gagal. Periksa tipe berkas, ukuran, dan sesi masuk.')
 media={kind:mode,src:(await res.json()).src}
 }else if(url.startsWith('/article-media/'))media={kind:mode,src:url}
 else media=interpret(url)
 const attrs={...media,alt:fields.alternative.value,caption:fields.caption.value,size:fields.size.value}
 if(editing)ed.commands.updateAttributes('media',attrs)
 else {
  ed.commands.insertContent({type:'media',attrs})
  const sel=ed.state.selection
  if(sel.node?.type.name==='media')ed.commands.setTextSelection(sel.to+1)
 }
 }
 modal.close();ed.view.focus()
 }catch(err){$('#problem').textContent=err.message}
 finally{loading=false;button.disabled=false;button.textContent=label}
}
for(const root of document.querySelectorAll('.writer')){
 const code=root.dataset.code,area=$('#text-'+code),bar=root.querySelector('.formatbar')
 const ed=new Editor({
 element:root.querySelector('.canvas'),content:root.querySelector('template').innerHTML,
 extensions:[StarterKit.configure({link:{openOnClick:false,autolink:false,HTMLAttributes:{target:null,rel:'noopener noreferrer'}}}),TextAlign.configure({types:['heading','paragraph']}),Image.configure({inline:true}),Media],
 editorProps:{attributes:{'aria-label':code==='id'?'Isi artikel':'Article text',role:'textbox','aria-multiline':'true'},
 handleKeyDown(v,e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();openInsert(ed,'link');return true}return false}}
 })
 area.closest('label').hidden=true
 const select=document.createElement('select');select.setAttribute('aria-label','Gaya paragraf')
 ;['Paragraf','Subjudul H2','Subjudul H3','Subjudul H4'].forEach((label,i)=>select.add(new Option(label,String(i?i+1:0))))
 select.onchange=()=>{const chain=ed.chain().focus();if(+select.value)chain.setHeading({level:+select.value}).run();else chain.setParagraph().run()}
 bar.append(select)
 const states=[]
 function add(key,label,content,run,pressed){
 const btn=document.createElement('button');btn.type='button';btn.title=label;btn.setAttribute('aria-label',label)
 btn.innerHTML=(icon[key]?'<svg viewBox="0 0 24 24"><path d="'+icon[key]+'"/></svg>':'')+content
 btn.onmousedown=e=>e.preventDefault();btn.onclick=run;bar.append(btn)
 if(pressed)states.push(()=>btn.setAttribute('aria-pressed',String(pressed())))
 return btn
 }
 for(const [key,title,html,command] of [
 ['bold','Tebal','<strong>B</strong>','toggleBold'],['italic','Miring','<em>I</em>','toggleItalic'],['underline','Garis bawah','<u>U</u>','toggleUnderline'],['strike','Coret','<s>S</s>','toggleStrike'],['bulletList','Daftar poin','','toggleBulletList'],['orderedList','Daftar nomor','','toggleOrderedList'],['blockquote','Kutipan','❝','toggleBlockquote'],['code','Kode','&lt;/&gt;','toggleCode']]){
 add(key,title,html,()=>ed.chain().focus()[command]().run(),()=>ed.isActive(key))}
 for(const [align,title] of [['left','Rata kiri'],['center','Tengah'],['right','Rata kanan']])add(align,title,'',()=>ed.chain().focus().setTextAlign(align).run(),()=>ed.isActive({textAlign:align}))
 add('hr','Garis pemisah','―',()=>ed.chain().focus().setHorizontalRule().run())
 for(const [key,label] of [['undo','Urungkan'],['redo','Ulangi']])add(key,label,'',()=>ed.chain().focus()[key]().run())
 for(const [kind,label] of [['link','Tautan'],['image','Gambar'],['video','Video']])add(kind,label,label,()=>openInsert(ed,kind),kind==='link'?()=>ed.isActive('link'):null).className='insert-action'
 function refresh(){
 states.forEach(fn=>fn());select.value=String(ed.getAttributes('heading').level||0)
 const n=ed.getText().split(/\s+/).filter(Boolean).length;root.querySelector('.count').textContent=n+' kata · '+Math.ceil(n/210)+' menit baca'
 }
 refresh();ed.on('selectionUpdate',refresh)
 ed.on('update',()=>{area.value=ed.isEmpty?'':prefix+ed.getHTML();area.dispatchEvent(new Event('input',{bubbles:true}));refresh()})
 root.querySelector('[data-preview]').onclick=async()=>{
 const preview=$('#preview'),body=preview.querySelector('.prose')
 preview.querySelector('h1').textContent=form.elements['title_'+code].value;body.textContent='Memuat…';preview.showModal();preview.scrollTop=0
 try{const res=await fetch('/cms/preview',{method:'POST',headers:{'X-CSRF-TOKEN':token,Accept:'application/json','Content-Type':'application/json'},body:JSON.stringify({body:area.value})})
 if(!res.ok)throw Error();body.innerHTML=(await res.json()).html}
 catch{body.textContent='Pratinjau gagal. Periksa sesi dan panjang teks.'}
 }
}
