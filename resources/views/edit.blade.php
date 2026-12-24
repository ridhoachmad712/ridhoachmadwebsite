@extends('studio')
@php($page=$item->topic==='page')
@section('main')
<div class="row page"><h2>{{$page?'Sunting halaman':($item->exists?'Sunting tulisan':(request('topic')==='research'?'Riset baru':'Tulisan baru'))}}</h2><a href="/cms{{$page?'?tab=page':(($item->topic??request('topic'))==='research'?'?tab=research':'')}}">← {{$page?'Halaman':(($item->topic??request('topic'))==='research'?'Riset':'Semua konten')}}</a></div>
<form id="editor" method="post" enctype="multipart/form-data" action="/cms/save{{ $item->exists?'/'.$item->id:'' }}">@csrf
<div class="editor"><section class="panel">
<div class="langpick"><button type="button" data-language="id" aria-pressed="true">Indonesia</button><button type="button" data-language="en" aria-pressed="false">English</button></div><div class="row"><small>{{$page&&$item->slug==='home'?'Nama dari pengaturan identitas otomatis ditambahkan setelah sapaan.':'Isi terjemahan dengan berpindah tab bahasa.'}}</small></div>
@foreach(['id'=>'Bahasa Indonesia','en'=>'English'] as $code=>$name)
<div class="language-block" id="block-{{$code}}">
<h3>{{$name}}</h3>
<label>{{$code==='en'?'Title':'Judul'}}<input name="title_{{$code}}" maxlength="220" value="{{old('title_'.$code,$item->{'title_'.$code})}}"></label>
<label>{{$code==='en'?'Text':'Isi'}}<textarea id="text-{{$code}}" name="body_{{$code}}">{{old('body_'.$code,$item->{'body_'.$code})}}</textarea></label>
@if(!$page||in_array($item->slug,['about','now']))
<div class="writer" data-code="{{$code}}">
<template>{!! \App\ArticleContent::render(old('body_'.$code,$item->{'body_'.$code})) !!}</template>
<div class="formatbar" role="toolbar" aria-label="Format tulisan"></div>
<div class="canvas"></div>
<div class="writerfoot"><small class="count"></small><button type="button" data-preview>Pratinjau ↗</button></div>
</div>
@endif
</div>
@endforeach
</section>
<aside><div class="panel">
@if(!$page)
<h3>Publikasi</h3>
<label>Jadwal terbit · WITA<input type="datetime-local" name="schedule" value="{{old('schedule',$item->published_at?->isFuture()?$item->published_at->timezone('Asia/Makassar')->format('Y-m-d\TH:i'):'')}}"></label>
<small>Kosongkan untuk langsung terbit. Draf tidak dijadwalkan.</small>
<label>Kategori<select name="topic">@foreach(app(\App\SiteSettings::class)->get('topics') as $k=>$v)<option value="{{$k}}" @selected(old('topic',$item->topic??request('topic'))===$k)>{{$v[0]}}</option>@endforeach</select></label>
<label>Sampul<select name="cover">
@foreach((str_contains($item->cover??'','/')?['keep'=>'Pertahankan unggahan']:[])+['none'=>'Tanpa gambar',7=>'Game',8=>'Robot',9=>'Musik',12=>'AI',13=>'Kaset',14=>'Film'] as $k=>$v)
<option value="{{$k}}" @selected((string)old('cover',$item->cover??'none')===(string)$k)>{{$v}}</option>
@endforeach</select></label>
<div id="current">@if($item->exists)@include('cover',['entry'=>$item])@endif</div>
@foreach([7,8,9,12,13,14] as $pic)<template id="pic-{{$pic}}">@include('art',['i'=>$pic])</template>@endforeach
<div id="selected"></div><button type="button" class="alt" id="choose-cover">Pilih dari pustaka</button>
<input type="hidden" name="library_id" value="{{old('library_id')}}">
<label>Unggah sampul<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<small>JPG, PNG, WebP · maksimal 4 MB</small>
<details id="sources" @if($item->journal||$item->link||old('topic',$item->topic??request('topic'))==='research') open @endif><summary>Jurnal & sumber</summary><label>Tahun publikasi<input type="number" min="1800" max="2100" name="publication_year" value="{{old('publication_year',$item->publication_year)}}"></label><label>Jurnal, volume, tahun<input name="journal" value="{{old('journal',$item->journal)}}"></label>
<label>Tautan DOI atau sumber<input type="url" name="link" placeholder="https://doi.org/…" value="{{old('link',$item->link)}}"></label>
</details>@if($item->sample)<label><input type="checkbox" name="sample" value="1" checked> Tandai sebagai contoh</label>@endif
@endif
@if(!$page||in_array($item->slug,['about','now']))<small>Pilih teks untuk mengatur format. Gunakan Ctrl + K untuk tautan. Klik gambar atau video untuk menyuntingnya.</small>@endif
</div></aside></div>
<div class="actions">
@if(!$page&&!$item->published_at)<button class="alt" name="action" value="draft">Simpan draf</button>@endif
<button id="publish" name="action" value="live" class="btn">{{$page?'Simpan halaman':($item->published_at?'Perbarui':'Terbitkan')}}</button>

@if($item->exists)<a target="_blank" href="/id/{{$page?$item->slug:'read/'.$item->slug}}">Lihat versi tersimpan ↗</a>@endif
<small id="unsaved" aria-live="polite"></small></div></form>
@if(!$page&&$item->published_at)
<form method="post" action="/cms/archive/{{$item->id}}" onsubmit="return confirm('Tarik tulisan dari situs dan simpan sebagai draf?')">@csrf<button>Kembalikan ke draf</button></form>
@endif
@if($history->count())
<details class="panel history"><summary>Riwayat versi ({{$history->count()}})</summary>
<p>Hingga 20 versi terakhir. Pemulihan mengganti isi dan sampul, termasuk untuk halaman yang sedang tayang. Status dan jadwal tetap sama.</p>
@foreach($history as $rev)
@php($snapshot=json_decode($rev->snapshot,true))
<form action="/cms/restore/{{$item->id}}/{{$rev->id}}" class="entry row" method="post" onsubmit="return confirm('Pulihkan versi ini?')">@csrf
<div><small>{{Illuminate\Support\Carbon::parse($rev->created_at)->timezone('Asia/Makassar')->format('d M Y · H:i:s')}} WITA</small>
<details><summary>{{$snapshot['title_id']?:$snapshot['title_en']}}</summary>
@foreach(['id','en'] as $lng)<p style="white-space:pre-wrap">{{\App\ArticleContent::plain($snapshot['body_'.$lng])}}</p>@endforeach</details></div><button class="alt">Pulihkan</button></form>
@endforeach</details>
@endif
<dialog id="preview"><button type="button" class="alt" onclick="this.parentElement.close()">Tutup ×</button><article class="reading"><h1></h1><div class="prose"></div></article></dialog>
@include('insert')
<dialog id="library-picker">@include('media-panel')</dialog>
<link rel="stylesheet" href="/article.css">
<script src="/editor.js?v=3" defer></script>
<script src="/visual.js?v={{filemtime(public_path('visual.js'))}}" defer></script>
<script>
let changed=false;const editor=document.querySelector('#editor');
editor.oninput=()=>changed=true;editor.onsubmit=()=>{changed=false};
window.onbeforeunload=e=>{if(changed){e.preventDefault();e.returnValue=true}}
</script>
@endsection