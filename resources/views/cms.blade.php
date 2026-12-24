@extends('studio')
@section('main')
@php
$categories=app(\App\SiteSettings::class)->get('topics');
$pagesTab=$tab==='page';
$stats=[
'posts'=>['Semua tulisan','pages',$all->count()],
'published'=>['Terbit','check',$all->filter(fn($p)=>$p->visible())->count()],
'draft'=>['Draf','pen',$all->whereNull('published_at')->count()],
'scheduled'=>['Terjadwal','clock',$all->where('published_at','>',now())->count()]
];
$heading=match($tab){'page'=>'Halaman situs','research'=>'Publikasi riset',''=>'Ringkasan',default=>$stats[$tab][0]??'Tulisan'};
@endphp
<div class="headline"><div><h1>{{$heading}}</h1>
<p>{{$pagesTab?'Ubah pengantar beranda, profil, aktivitas, dan halaman riset.':($tab==='research'?'Kelola publikasi ilmiah, jurnal, dan tautan DOI.':'Kelola tulisan, catatan, dan publikasi riset Anda.')}}</p></div>
@if(!$pagesTab)<a href="/cms/edit{{$tab==='research'?'?topic=research':''}}" class="btn"><svg><use href="#ic-plus"/></svg>{{$tab==='research'?'Riset baru':'Tulisan baru'}}</a>@endif</div>
@if(!$pagesTab&&$tab!=='research')
<div class="stats">
@foreach($stats as $key=>[$name,$icon,$count])
<a href="/cms?tab={{$key}}" class="{{$key}}" @if($tab===$key)aria-current="page"@endif>
<span><svg><use href="#ic-{{$icon}}"/></svg></span><div><small>{{$name}}</small><strong>{{$count}}</strong></div></a>
@endforeach</div>
@endif
<section class="panel library">
<div class="bar">
<h2>{{$pagesTab?'Halaman':($tab===''?'Terakhir diperbarui':'Daftar konten')}}</h2>
<label class="lookup"><svg><use href="#ic-search"/></svg><input type="search" id="query" placeholder="Cari judul…" aria-label="Cari judul"></label>
@if(!$pagesTab&&$tab!=='research')
<select id="category" aria-label="Kategori"><option value="">Semua kategori</option>
@foreach($categories as $key=>$pair)<option value="{{$key}}">{{$pair[0]}}</option>@endforeach</select>
@endif
<select id="sort" aria-label="Urutkan"><option value="new">Terbaru</option><option value="old">Terlama</option><option value="name">Judul A–Z</option></select>
</div>
<div class="record headings"><span>{{$pagesTab?'Halaman':'Judul'}}</span><span>Status</span><span>Bahasa</span><span>{{$tab==='scheduled'?'Jadwal':'Diperbarui'}}</span><span>Aksi</span></div>
<div id="results">
@foreach($items as $item)
@php
$name=$pagesTab?['home'=>'Beranda','now'=>'Kini','about'=>'Tentang','research'=>'Riset'][$item->slug]:($item->title_id?:$item->title_en);
$status=$item->visible()?'published':($item->published_at?'scheduled':'draft');
$date=($tab==='scheduled'?$item->published_at:$item->updated_at)?->copy()->timezone('Asia/Makassar');
@endphp
<div class="record data" data-title="{{$name}}" data-search="{{$item->title_id}} {{$item->title_en}} {{$item->journal}}" data-topic="{{$item->topic}}" data-date="{{$date?->timestamp}}">
<a class="titlecell" href="/cms/edit/{{$item->id}}">
<span class="mini">@if(!$pagesTab&&$item->cover!=='none')@include('cover',['entry'=>$item])@else<svg><use href="#ic-{{$pagesTab?'pages':'pen'}}"/></svg>@endif</span>
<div><strong>{{$name}}</strong><small>{{$pagesTab?$item->title_id:$categories[$item->topic][0]}}{{$item->sample?' · Contoh':''}}</small></div></a>
<span class="pill {{$status}}">{{$item->statusLabel()}}</span>
<span class="languages">@if($item->title_id&&$item->body_id)<span>ID</span>@endif @if($item->title_en&&$item->body_en)<span>EN</span>@endif</span>
<time>@if($tab!=='scheduled'){{$date?->locale('id')->translatedFormat('d M Y')}}@endif @if($status==='scheduled')<small>Terbit {{$item->published_at->copy()->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y · H:i')}} WITA</small>@endif</time>
<div class="rowlinks"><a target="_blank" title="Lihat" aria-label="Lihat {{$name}}" href="/id/{{$pagesTab?$item->slug:'read/'.$item->slug}}"><svg><use href="#ic-eye"/></svg></a><a title="Sunting" aria-label="Sunting {{$name}}" href="/cms/edit/{{$item->id}}"><svg><use href="#ic-pen"/></svg></a></div>
</div>
@endforeach</div>
<div id="empty" @if(count($items)) hidden @endif><h3>{{count($items)?'Tidak ada hasil':'Belum ada konten'}}</h3>
@if(count($items))<button id="clear">Hapus filter</button>@else<a href="/cms/edit{{$tab==='research'?'?topic=research':''}}">Buat tulisan →</a>@endif</div>
<div class="pager"><span aria-live="polite" id="total"></span><button id="prev">← Sebelumnya</button><button id="next">Berikutnya →</button></div>
</section>
@endsection