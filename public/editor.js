const form=document.querySelector('#editor'),fields=form.elements;
if(fields.schedule){
    const submit=document.querySelector('#publish'), initial=submit.textContent;
    fields.schedule.oninput=()=>{submit.textContent=fields.schedule.value?'Simpan jadwal':initial};
    fields.schedule.oninput();
    let temp;
    function image(){
        const box=document.querySelector('#selected'),file=fields.image.files[0];
        document.querySelector('#current').hidden=file||fields.cover.value!=='keep';
        box.replaceChildren();
        if(temp)URL.revokeObjectURL(temp);
        if(file){
            const img=new Image();img.alt='Pratinjau sampul';img.className='cover';img.src=temp=URL.createObjectURL(file);box.append(img);
        }else{
            const preset=document.querySelector('#pic-'+fields.cover.value);
            if(preset)box.append(preset.content.cloneNode(true));
        }
    }
    fields.cover.onchange=()=>{fields.image.value='';image()};
    fields.image.onchange=image;image();
}
