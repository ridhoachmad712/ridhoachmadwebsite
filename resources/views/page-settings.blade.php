@extends('studio')
@section('main')
@php
$cfg=app(\App\SiteSettings::class);
$copy=$cfg->labels()+$cfg->get('words');
$hidden=old('hidden',$values['hidden']);
$ordered=old('positions',$values['positions']);
$ordered=is_array($ordered)?array_replace($values['positions'],$ordered):$values['positions'];
asort($ordered,SORT_NUMERIC);
$preview=$key==='read'?($example?'read/'.$example->slug:null):$key;
@endphp
<div class="row page"><h2>Desain halaman</h2>
@if($preview)<a target="_blank" rel="noopener" href="/id/{{$preview}}">Lihat halaman ↗</a>@endif</div>
<div class="home-tabs">
@foreach(config('pages') as $slug=>$def)
<a class="{{$key===$slug?'on':''}}" href="/cms/settings/page-{{$slug}}">{{$def['name']}}</a>
@endforeach
</div>
<div class="page-tools">
@if($pageEntry)<a href="/cms/edit/{{$pageEntry->id}}">Sunting judul & isi ↗</a>@endif
@if($key==='research')<a href="/cms?tab=research">Kelola publikasi ↗</a>@endif
@if(in_array($key,['read','writing','now']))<a href="/cms?tab=posts">{{$key==='now'?'Sunting catatan':'Sunting tulisan & sampul'}} ↗</a>@endif
@if($key==='read'&&$example)<a href="/cms/edit/{{$example->id}}">Sunting artikel terbaru ↗</a>@endif
@if(isset($schema['categories']))<a href="/cms/settings/topics">Kelola kategori ↗</a>@endif
<a href="/cms/settings/menu">Navigasi & footer ↗</a>
</div>
<form class="panel config page-config" action="/cms/settings/{{$group}}" method="post">@csrf
<div class="layout-title"><h3>{{$schema['name']}}</h3><p>{{$key==='read'?'Tata letak berlaku untuk semua artikel. Isi, judul, sumber dan sampul mengikuti editor tiap tulisan.':'Perubahan di formulir ini hanya berlaku untuk halaman ini.'}}</p></div>
<h3>Susunan bagian</h3>
<p>Angka terkecil muncul di atas. Centang untuk menyembunyikan bagian.</p>
@foreach(array_keys($ordered) as $part)
@continue(!isset($schema['blocks'][$part]))
<div class="part-row">
<input type="number" aria-label="Urutan {{$schema['blocks'][$part]}}" min="1" max="99" name="positions[{{$part}}]" value="{{$ordered[$part]}}" required>
<strong>{{$schema['blocks'][$part]}}</strong>
<label><input type="checkbox" name="hidden[]" value="{{$part}}" @checked(in_array($part,$hidden))> Sembunyikan</label>
</div>
@endforeach
@if(isset($schema['limit']))
<label>{{['writing'=>'Tulisan per halaman','research'=>'Publikasi per halaman','read'=>'Jumlah rekomendasi','now'=>'Jumlah catatan'][$key]}}
<input type="number" name="limit" min="1" max="24" required value="{{old('limit',$values['limit'])}}"></label>
@endif
@if(in_array($key,['read','research']))
<label>{{$key==='read'?'Sumber rekomendasi':'Tampilkan pertanyaan riset'}}
<select name="mode">
@foreach(($key==='read'?['latest'=>'Tulisan terbaru','topic'=>'Kategori yang sama']:['empty'=>'Saat belum ada publikasi','always'=>'Selalu']) as $m=>$name)
<option value="{{$m}}" @selected(old('mode',$values['mode'])===$m)>{{$name}}</option>
@endforeach</select></label>
@endif
@if($key==='about')
<div class="pair">
@foreach(['primary'=>'Tujuan tombol utama','secondary'=>'Tujuan tombol kedua'] as $field=>$name)
<label>{{$name}}<select name="{{$field}}">
@foreach($cfg->targets() as $dest=>$text)<option value="{{$dest}}" @selected(old($field,$values[$field])===$dest)>{{$text}}</option>@endforeach
</select></label>
@endforeach
</div>
@endif
<details open><summary>Elemen yang disembunyikan</summary>
<div class="switches">
@foreach($schema['options']+['header'=>'Header','footer'=>'Footer','night'=>'Mode malam','secret'=>'Kejutan kota'] as $field=>$name)
<label><input type="checkbox" name="hidden[]" value="{{$field}}" @checked(in_array($field,$hidden))> {{$name}}</label>
@endforeach
</div></details>
@if(isset($schema['categories']))
<details><summary>Sembunyikan kategori dari daftar</summary><div class="switches">
@foreach($cfg->get('topics') as $field=>$pair)
<label><input type="checkbox" name="omit[]" value="{{$field}}" @checked(in_array($field,old('omit',$values['omit'])))> {{$pair[0]}}</label>
@endforeach
</div></details>
@endif
<details><summary>Teks Indonesia dan Inggris</summary><p>Kosongkan untuk mengikuti teks situs. Teks abu-abu menunjukkan nilai bawaan.</p>
@foreach($schema['labels'] as $field)
<div class="setting"><strong>{{$cfg->defaults['copy'][$field][0]??$copy[$field][0]}}</strong>
<div class="pair">@foreach(['Indonesia','English'] as $idx=>$language)
<label>{{$language}}<input maxlength="180" name="overrides[{{$field}}][{{$idx}}]" placeholder="{{$copy[$field][$idx]}}" value="{{old('overrides.'.$field.'.'.$idx,$values['overrides'][$field][$idx]??'')}}"></label>
@endforeach</div></div>
@endforeach
</details>
@if(isset($schema['module']))
@php
$module=$schema['module'];
$fields=$values['module']??$cfg->get($module);
$custom=old('custom',$values['module']!==null);
@endphp
<details @if($custom||$errors->any()) open @endif><summary>Isi khusus · {{$cfg::AREAS[$module]}}</summary>
<p>Secara bawaan bagian ini mengikuti beranda. Aktifkan versi khusus agar bisa menyuntingnya secara terpisah. Menonaktifkannya dan menyimpan akan mengembalikan isi beranda.</p>
<input type="hidden" name="custom" value="0"><label><input id="custom" type="checkbox" name="custom" value="1" @checked($custom)> Gunakan versi khusus</label>
<fieldset id="module" @disabled(!$custom) @if(!$custom) hidden @endif>
@foreach($fields as $field=>$pair)
@continue($field==='omit')
@if(preg_match('/^(title|label)(\d)$/',$field,$match)&&($module!=='shelf'||$match[1]==='label'))
<h3>Item {{$match[2]+1}}</h3>
<label><input type="checkbox" name="module[omit][]" value="{{$match[2]}}" @checked(in_array($match[2],old('module.omit',$fields['omit'])))> Sembunyikan item</label>
@endif
@if(is_array($pair))
<strong>{{['badge'=>'Label','intro'=>'Pengantar','headline'=>'Judul bagian','text'=>'Keterangan','title'=>'Judul','label'=>'Aktivitas'][rtrim($field,'0123456789')]}}</strong>
<div class="pair">@foreach(['Indonesia','English'] as $idx=>$language)
<label>{{$language}}<textarea rows="2" name="module[{{$field}}][{{$idx}}]" maxlength="320" required>{{old('module.'.$field.'.'.$idx,$pair[$idx])}}</textarea></label>
@endforeach</div>
@else
<label>{{$field[0]==='x'?'Dari kiri (%)':'Dari atas (%)'}}<input type="number" required min="0" max="88" name="module[{{$field}}]" value="{{old('module.'.$field,$pair)}}"></label>
@endif
@endforeach
</fieldset></details>
@endif
<details open><summary>Ilustrasi pixel art</summary>
<p>Simpan perubahan sebelum membuka galeri. Sampul diatur di editor masing-masing tulisan. @if(in_array($key,['writing','read'])) Gambar pengganti dipakai untuk kartu tanpa sampul dan kartu catatan dengan tanda kutip aktif. @endif</p>
<div class="slot-links">
@foreach($schema['art'] as $number)
<a href="/cms/settings/art#art{{$number}}"><span class="mini-art">@include('art',['i'=>$number])</span>{{$cfg::SLOTS[$number]}} ↗</a>
@endforeach
<a href="/cms/settings/art">Semua ilustrasi ↗</a><a href="/cms/media">Pustaka media ↗</a>
</div></details>
@include('controls',['area'=>$group])
</form>
<script defer src="/settings.js"></script>
@endsection