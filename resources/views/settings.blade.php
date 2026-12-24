@extends('studio')
@section('title','Kelola situs')
@section('main')
@php
$cfg=app(\App\SiteSettings::class);
$targets=$cfg->targets();
$hints=['brand'=>'Nama situs dan judul tab','accent'=>'Nama berwarna di beranda','description'=>'Deskripsi situs','copyright'=>'Teks hak cipta','admin'=>'Tautan admin'];
@endphp
<div class="row page"><h2>{{$cfg::AREAS[$group]}}</h2><a href="/cms">← Studio</a></div>
@if(in_array($group,['sections','shelf','desk','focus','words']))
<div class="home-tabs">@foreach(['sections'=>'Tata letak','shelf'=>'Rak saya','focus'=>'Sorotan riset','desk'=>'Meja digital','words'=>'Label beranda','art'=>'Pixel art ↗'] as $k=>$name)
<a class="{{$k===$group?'on':''}}" href="/cms/settings/{{$k}}">{{$name}}</a>
@endforeach</div>
@endif
@if($group==='portfolio')
@include('portfolio-settings')
@elseif($group==='music')
@include('music-settings')
@elseif($group==='art')
<p>Unggah PNG transparan, WebP atau JPG hingga 4 MB. Setiap ilustrasi disimpan terpisah. Gambar pengganti memakai gerakan utuh agar sesuai dengan bentuk barunya.</p>
<div class="artfilters" aria-label="Filter ilustrasi">@foreach(['all'=>'Semua','hero'=>'Objek beranda','covers'=>'Sampul','profile'=>'Profil & halaman','extra'=>'Rak, riset, meja & kota','pages'=>'Desain halaman'] as $filter=>$text)<button type="button" data-part="{{$filter}}" aria-pressed="{{$filter==='all'?'true':'false'}}">{{$text}}</button>@endforeach</div>
<div class="gallery">
@foreach($cfg::SLOTS as $number=>$name)
@php
$key='art'.$number;
$v=$cfg->get($key);
$hero=$number>=1&&$number<=6;
@endphp
<form class="panel slot" id="{{$key}}" method="post" action="/cms/settings/{{$key}}" enctype="multipart/form-data">@csrf
<div class="row"><h3>{{$name}}</h3><small>{{$v['show']?($v['asset']?'Kustom':'Bawaan'):'Tersembunyi'}}</small></div>
<div class="checker"><div class="thumb">{{$v['show']?'':' '}}@include('art',['i'=>$number])</div></div>
<template>@include('art',['i'=>$number,'demo'=>true])</template>
<details class="slot-controls"><summary>Atur ilustrasi</summary><label>Gambar<select name="asset"><option value="">Ilustrasi bawaan</option>
@foreach($media as $pic)<option value="{{$pic->id}}" @selected($v['asset']==$pic->id)>#{{$pic->id}} · {{$pic->name}}</option>@endforeach</select></label>
<input type="hidden" name="library_id"><button type="button" class="alt choose-art">Pilih dari pustaka</button><label>Atau unggah gambar baru<input type="file" name="file" accept="image/png,image/webp,image/jpeg"></label>
<div class="pair"><label>Label ID<input required name="label[0]" maxlength="90" value="{{$v['label'][0]}}"></label><label>Label EN<input required name="label[1]" maxlength="90" value="{{$v['label'][1]}}"></label></div>
<input type="hidden" name="show" value="0"><label><input type="checkbox" name="show" value="1" @checked($v['show'])> Tampilkan ilustrasi</label>
@if($hero)
<label>Saat diklik<select name="target">@foreach($targets as $to=>$text)<option value="{{$to}}" @selected($v['target']===$to)>{{$text}}</option>@endforeach</select></label>
<label>Animasi<select name="effect">@foreach($cfg::EFFECTS as $mode=>$text)<option value="{{$mode}}" @selected($mode===$v['effect'])>{{$text}}</option>@endforeach</select></label>
@else
<input type="hidden" name="effect" value="original"><input type="hidden" name="target" value="home">
@endif
@include('controls',['area'=>$key])</details>
</form>
@endforeach</div>
<dialog id="library-picker">@include('media-panel')</dialog>
@else
@if($group==='sections')
<p>Ubah sapaan dan pengantar melalui <a href="/cms?tab=page"><b>Halaman → Beranda</b></a>. Ubah catatan melalui <a href="/cms?tab=posts"><b>Tulisan → Catatan</b></a>. Gunakan menu Identitas untuk nama berwarna.</p>
@endif
@if(in_array($group,['shelf','desk','focus']))
<p><a href="/cms/settings/art#art{{['shelf'=>15,'desk'=>19,'focus'=>21][$group]}}"><b>Kelola ilustrasi →</b></a> @if($group==='focus')Pertanyaan berikut muncul saat belum ada publikasi. Pilih riset unggulan melalui <a href="/cms/settings/portfolio">Portofolio akademik</a>. @endif</p>
@endif
<form method="post" action="/cms/settings/{{$group}}" class="panel config">@csrf
<h3>{{$cfg::AREAS[$group]}}</h3>
@if(in_array($group,['copy','topics']))
<label class="findlabel">Cari {{$group==='copy'?'teks':'kategori'}}<input type="search" id="labelsearch" placeholder="Ketik dalam bahasa Indonesia atau Inggris…"></label>
<small id="matches" aria-live="polite"></small>
@endif
@foreach($values as $key=>$pair)
@continue(in_array($key,['hidden','links','order','positions','omit'])||!is_array($pair))
@if(in_array($group,['shelf','desk','focus'])&&preg_match('/^(label|title)([0-3])$/',$key,$parts)&&($group!=='shelf'||$parts[1]==='label'))
@php($n=(int)$parts[2])
<h3>Item {{$n+1}}</h3>
<label><input type="checkbox" name="omit[]" value="{{$n}}" @checked(in_array($n,$values['omit']))> Sembunyikan item ini</label>
@if($group==='desk')
<div class="pair">@foreach(['x'=>'Dari kiri (%)','y'=>'Dari atas (%)'] as $axis=>$caption)
<label>{{$caption}}<input type="number" required min="0" max="88" name="{{$axis.$n}}" value="{{$values[$axis.$n]}}"></label>
@endforeach</div>
@endif
@endif
<div class="setting">
<strong>{{$hints[$key]??$cfg->defaults[$group][$key][0]??$pair[0]}}</strong>
<div class="pair">
@foreach(['Indonesia','English'] as $idx=>$language)
<label>{{$language}}<input required name="{{$key}}[{{$idx}}]" maxlength="{{$key==='description'||in_array($group,['desk','focus','shelf','words'])?320:120}}" value="{{old($key.'.'.$idx,$pair[$idx])}}"></label>
@endforeach</div>
@if($group==='menu')<div class="row">
<label>Urutan <input type="number" min="1" max="99" required name="order[{{$key}}]" value="{{$values['order'][$key]}}"></label>
<label><input type="checkbox" name="hidden[]" value="{{$key}}" @checked(in_array($key,$values['hidden']))> Sembunyikan dari menu</label></div>@endif
</div>
@endforeach
@if($group==='identity')
<input type="hidden" name="adminLink" value="0"><label><input type="checkbox" name="adminLink" value="1" @checked($values['adminLink'])> Tampilkan tautan CMS di footer</label>
@elseif($group==='menu')
<label><input type="checkbox" name="hidden[]" value="search" @checked(in_array('search',$values['hidden']))> Sembunyikan ikon pencarian</label>
<h3>Tautan di footer</h3>
<div id="links"></div><button type="button" class="alt" id="add">+ Tambah tautan</button>
<script>
const links=document.querySelector('#links');let seq=0;
function addLink(data={}){
 const box=document.createElement('div');box.className='extra';
 for(const [name,label] of Object.entries({id:'Label ID',en:'Label EN',url:'URL'})){
 const l=document.createElement('label'),input=document.createElement('input');
 l.textContent=label;input.name='links['+seq+']['+name+']';input.required=true;input.value=data[name]||'';
 input.type=name==='url'?'url':'text';l.append(input);box.append(l)}
 const button=document.createElement('button');button.type='button';button.innerText='Lepas';button.onclick=()=>box.remove();box.append(button);links.append(box);seq++
}
const existing=@json(array_values(old('links',$values['links'])));
existing.forEach(addLink);document.querySelector('#add').onclick=()=>addLink()
</script>
@elseif($group==='sections')
<div class="pair">
@foreach(['primary'=>'Tujuan tombol utama','secondary'=>'Tujuan tombol kedua'] as $key=>$label)
<label>{{$label}}<select name="{{$key}}">@foreach(($key==='secondary'?['random'=>'Tulisan acak']:[])+$targets as $to=>$text)<option value="{{$to}}" @selected($values[$key]===$to)>{{$text}}</option>@endforeach</select></label>
@endforeach</div>
<div class="pair">
<label>Jumlah tulisan<input type="number" name="limit" min="1" max="12" value="{{$values['limit']}}" required></label>
<label>Jumlah catatan<input type="number" name="notes" min="1" max="10" value="{{$values['notes']}}" required></label>
</div>
<label>Transisi saat menggulir beranda<select name="transition">
@foreach(['rush'=>'Pixel Rush · putaran 3D, kartu beruntun dan percikan piksel','rise'=>'Naik perlahan dan memudar masuk','fade'=>'Muncul perlahan','off'=>'Tanpa transisi'] as $style=>$caption)
<option value="{{$style}}" @selected($values['transition']===$style)>{{$caption}}</option>
@endforeach
</select></label>
<input type="hidden" name="animation" value="0"><label><input type="checkbox" name="animation" value="1" @checked($values['animation'])> Aktifkan animasi beranda</label>
<h3>Tata letak</h3>
<p>Angka terkecil tampil lebih dahulu. Header dan footer berada di tepi halaman.</p>
@foreach($cfg::BLOCKS as $key=>$title)
<div class="row setting"><label>{{$title}}<input type="number" min="1" max="99" name="positions[{{$key}}]" value="{{$values['positions'][$key]}}" required></label>
<label><input type="checkbox" name="hidden[]" value="{{$key}}" @checked(in_array($key,$values['hidden']))> Sembunyikan</label></div>
@endforeach
<label>Tulisan pilihan<select name="featured"><option value="">Otomatis · tulisan terbaru</option>@foreach($choices as $entry)<option value="{{$entry->id}}" @selected($values['featured']==$entry->id)>{{$entry->title('id')}}</option>@endforeach</select></label>
<h3>Sembunyikan kategori dari minat</h3>
@foreach($cfg->get('topics') as $key=>$pair)
<label><input type="checkbox" name="omit[]" value="{{$key}}" @checked(in_array($key,$values['omit']))> {{$pair[0]}}</label>
@endforeach
<h3>Sembunyikan dari beranda</h3>
@foreach(['primary'=>'Tombol utama','secondary'=>'Tombol kedua','header'=>'Header','footer'=>'Footer','secret'=>'Kejutan kota','night'=>'Sakelar siang dan malam'] as $key=>$title)
<label><input type="checkbox" name="hidden[]" value="{{$key}}" @checked(in_array($key,$values['hidden']))> {{$title}}</label>
@endforeach
@elseif($group==='topics')
<h3 id="newcategory">Tambah kategori</h3><p>Kosongkan bila hanya mengubah nama. Kategori tambahan tetap ada saat label bawaan dipulihkan agar tulisan lama tetap terhubung.</p>
<div class="pair"><label>Indonesia<input name="new_id" value="{{old('new_id')}}"></label><label>English<input name="new_en" value="{{old('new_en')}}"></label></div>
@endif
@include('controls',['area'=>$group])
</form>
@endif
<script defer src="/settings.js"></script>
@endsection