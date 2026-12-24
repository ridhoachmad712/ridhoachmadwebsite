@php
$settings=app(\App\SiteSettings::class);
$labels=$settings->labels();
$en=$en??0;
$menu=$settings->get('menu');
$order=$menu['order'];
asort($order);
@endphp
<!doctype html>
<html lang="{{ $lang??'id' }}"><head><link rel="stylesheet" href="/pieces.css"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title','Studio') · {{$labels['brand'][$en]}}</title><meta name="description" content="{{$labels['description'][$en]}}"><link rel="stylesheet" href="/style.css">
<link rel="stylesheet" href="/studio.css"><link rel="stylesheet" href="/polish.css"><script defer src="/motion.js"></script><link rel="stylesheet" href="/settings.css"><link rel="stylesheet" href="/article.css"></head>
<body class="{{ isset($lang)?'site':'studio' }}">
<header><a href="{{ isset($lang)?'/'.$lang:'/' }}" class="brand">@include('art',['i'=>0]) {{$labels['brand'][$en]}}</a>
@isset($lang)
<nav>
@foreach(array_keys($order) as $path)
@continue(in_array($path,$menu['hidden']))
<a class="{{ $section===$path?'on':'' }}" href="/{{$lang}}/{{$path}}">{{$menu[$path][$en]}}</a>
@endforeach
@if(!in_array('search',$menu['hidden']))<a href="/{{$lang}}/writing#search" aria-label="{{$labels['line19'][$en]}}"><svg class="search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="10" cy="10" r="8"/><path d="M16 16L23 23"/></svg></a>@endif</nav>
<div class="lang">@foreach(['id','en'] as $code)
<a class="{{$code===$lang?'on':''}}" href="/{{$code}}/{{$section}}{{ $item?'/'.$item->slug:'' }}{{ request()->getQueryString()?'?'.request()->getQueryString():'' }}">{{strtoupper($code)}}</a>
@endforeach</div>
@else
@auth
<nav><a href="/cms">Studio</a><a href="/cms/settings">Kelola situs</a><a href="/" target="_blank">Lihat situs ↗</a><form method="post" action="/logout">@csrf<button>Keluar</button></form></nav>
@endauth
@endisset
</header>
<main>
@if(session('status'))<p role="status" class="notice">{{session('status')}}</p>@endif
@if($errors->any())<div role="alert" class="notice">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</div>@endif
@yield('main')
</main>
<footer><span>© {{date('Y')}} {{$labels['copyright'][$en]}}</span>
@foreach($menu['links'] as $link)<a href="{{$link['url']}}" rel="noopener noreferrer">{{$link[$lang??'id']}} ↗</a>@endforeach
@if($labels['adminLink']||!isset($lang))<a href="/cms">{{$labels['admin'][$en]}} ↗</a>@endif</footer>
</body></html>