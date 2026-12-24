for(const form of document.querySelectorAll('.slot')){
 const {asset,file}=form.elements, preview=form.querySelector('.thumb');
 let temporary;
 form.querySelector('.choose-art').onclick=()=>window.chooseAsset('image',media=>{
   file.value='';asset.value='';form.elements.library_id.value=media.id;
   const image=new Image();image.src=media.src;image.alt=media.title;
   preview.replaceChildren(image);dirty.add(form);
 });
 function update(){
  form.elements.library_id.value='';
  if(temporary)URL.revokeObjectURL(temporary);
  preview.replaceChildren();
  if(file.files[0]||asset.value){
   const img=new Image();
   img.src=file.files[0]?(temporary=URL.createObjectURL(file.files[0])):'/illustration/'+asset.value;
   img.alt='Pratinjau';preview.append(img);
  }else preview.append(form.querySelector('template').content.cloneNode(true));
 }
 asset.onchange=()=>{file.value='';update()};file.onchange=update;
}
let dirty=new Set();
for(const form of document.querySelectorAll('.slot,.config')){
 form.oninput=()=>dirty.add(form);
 form.addEventListener('submit',e=>{
 if([...dirty].some(other=>other!==form)&&!confirm('Perubahan lain belum disimpan dan akan hilang. Lanjutkan?')){e.preventDefault();return}
 dirty.clear()
 })
}
window.onbeforeunload=e=>{if(dirty.size){e.preventDefault();e.returnValue=true}}
const custom=document.querySelector('#custom');
if(custom){
 const fields=document.querySelector('#module');
 custom.onchange=()=>{fields.hidden=fields.disabled=!custom.checked};
}
document.querySelector('.page-config')?.addEventListener('invalid',event=>{
 const panel=event.target.closest('details');if(panel)panel.open=true;
},true)
