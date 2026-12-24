@php
$cfg=app(\App\SiteSettings::class);
$brand=$cfg->labels()['brand'][0];
$active=request()->is('cms/media')?'media':(request()->is('cms/settings*')?($group??'identity'):(request()->is('cms/edit*')?'edit':($tab??'')));
$links=[
 'Konten'=>[''=>['Ringkasan','grid','/cms'],'posts'=>['Tulisan','pen','/cms?tab=posts'],'research'=>['Riset','book','/cms?tab=research'],'portfolio'=>['Portofolio akademik','book','/cms/settings/portfolio'],'page'=>['Halaman','pages','/cms?tab=page'],'media'=>['Pustaka media','image','/cms/media'],'topics'=>['Kategori','tag','/cms/settings/topics']],
 'Tampilan'=>['sections'=>['Beranda','home','/cms/settings/sections'],'page-writing'=>['Desain halaman','pages','/cms/settings/page-writing'],'music'=>['Musik situs','sound','/cms/settings/music'],'art'=>['Pixel art','pixel','/cms/settings/art'],'menu'=>['Navigasi & footer','list','/cms/settings/menu']],
 'Pengaturan'=>['identity'=>['Identitas situs','settings','/cms/settings/identity'],'copy'=>['Teks antarmuka','type','/cms/settings/copy']]
];
$crumb=str_starts_with($active,'page-')?'Desain halaman':($cfg::AREAS[$active]??'Editor');
foreach($links as $list){if(isset($list[$active])){$crumb=$list[$active][0];}}
if(in_array($active,['draft','scheduled','published'])){$crumb='Tulisan';}
@endphp
<!doctype html><html lang="id"><head><link rel="stylesheet" href="/pieces.css"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>{{$crumb}} · Studio {{$brand}}</title>
@foreach(['style','studio','polish','settings','dashboard'] as $sheet)
<link rel="stylesheet" href="/{{$sheet}}.css?v={{filemtime(public_path($sheet.'.css'))}}">
@endforeach
<script defer src="/dashboard.js?v={{filemtime(public_path('dashboard.js'))}}"></script>@if(request()->is('cms/media','cms/edit*','cms/settings/art'))
<meta name="csrf-token" content="{{csrf_token()}}">
<link rel="stylesheet" href="/library.css?v={{filemtime(public_path('library.css'))}}"><script defer src="/library.js?v={{filemtime(public_path('library.js'))}}"></script>
@endif
</head>
<body class="studio {{auth()->check()?'workspace':'signin'}}">
@include('symbols')
@auth
<a class="skip" href="#main">Langsung ke konten</a>
<aside id="rail">
<a class="logo" href="/cms"><span class="mark"></span>Studio</a>
@foreach($links as $title=>$list)
<div class="navgroup"><p>{{$title}}</p>
@foreach($list as $key=>[$label,$icon,$url])
<a href="{{$url}}" @if(($key==='page-writing'&&str_starts_with($active,'page-'))||$active===$key||($key==='sections'&&in_array($active,['shelf','desk','focus','words']))||($key==='posts'&&in_array($active,['draft','scheduled','published','edit']))) aria-current="page" @endif><svg><use href="#ic-{{$icon}}"/></svg>{{$label}}</a>
@endforeach</div>
@endforeach
<form action="/logout" method="post">@csrf<button><svg><use href="#ic-out"/></svg>Keluar</button></form>
</aside>
<button id="shade" hidden aria-label="Tutup menu"></button>
<div class="topbar">
<button id="drawer" aria-controls="rail" aria-expanded="false" aria-label="Menu navigasi"><svg><use href="#ic-list"/></svg></button>
<div class="crumb"><a href="/cms">Studio</a><span>/</span>{{$crumb}}</div>
<a class="live" href="/" target="_blank">Lihat situs <svg><use href="#ic-open"/></svg></a>
<a href="/cms/settings/identity" class="account">@include('art',['i'=>0])<span>{{$brand}}</span></a>
</div>
@else
<a class="logo" href="/"><span class="mark"></span>Studio</a>
@endauth
<main id="main">
@if(session('status'))<p role="status" class="notice">{{session('status')}}</p>@endif
@if($errors->any())<div role="alert" class="notice">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</div>@endif
@yield('main')
</main></body></html>