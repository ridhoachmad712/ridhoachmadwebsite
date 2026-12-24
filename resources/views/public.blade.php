@php
$page=$pages->get($section);
$portfolio=$settings->get('portfolio');
$activeTopics=$portfolio['mode']!=='latest'&&in_array($section,['home','about'])?\App\Models\Entry::published()->reorder()->distinct()->pluck('topic')->all():[];
$en=(int)($lang==='en');
$labels=$settings->labels()+$settings->get('words');
foreach($layout['overrides']??[] as $name=>$translations){
foreach($translations as $idx=>$text){
if(filled($text)){$labels[$name][$idx]=$text;}
}
}
$t=fn($key)=>$labels[$key][$en];
$label=$item?->title($lang)??$page?->title($lang)??$t('writing');
$active=$item?($item->topic==='research'?'research':'writing'):$section;
$menu=$settings->get('menu');
$hide=$layout['hidden']??$sections['hidden'];
if(isset($layout)){
$sections['omit']=$layout['omit'];
$blockOrder=$layout['positions'];
asort($blockOrder);
}
$visible=fn($key)=>!in_array($key,$hide);
$positions=$sections['positions'];
asort($positions);
$nav=$menu['order'];
asort($nav);
$hasSearch=!in_array('search',$menu['hidden']);
$art=fn($i)=>$settings->get('art'.$i);
$plain=fn($entry)=>\App\ArticleContent::plain($entry->body($lang)??'');
$home=$pages->get('home');
$arrow='<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h18m-7-7 7 7-7 7"/></svg>';
@endphp
<!doctype html>
<html lang="{{$lang}}"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="description" content="{{$t('description')}}">
<title>@if($section!=='home'){{$label}} · @endif{{$t('brand')}}</title>
<link rel="stylesheet" href="/pieces.css"><link rel="stylesheet" href="/home.css?v={{filemtime(public_path('home.css'))}}">
@if($section!=='home')
<link rel="stylesheet" href="/article.css">
<link rel="stylesheet" href="/pages.css?v={{filemtime(public_path('pages.css'))}}">
@if($item)<script defer src="/motion.js?v={{filemtime(public_path('motion.js'))}}"></script>@endif
@endif
<script defer src="/home.js?v={{filemtime(public_path('home.js'))}}-2"></script></head>
<body data-transition="{{$section==='home'&&$sections['animation']?$sections['transition']:'off'}}" data-page="{{$section}}" id="top" class="{{$sections['animation']?'':'still'}}">
@if($visible('header'))
<header class="wrap"><a class="brand" href="/{{$lang}}">@include('art',['i'=>0]){{$t('brand')}}</a>
<nav id="navigation">
@foreach($nav as $key=>$rank)
@continue(in_array($key,$menu['hidden']))
<a @if($active===$key) aria-current="page" @endif href="/{{$lang}}/{{$key}}">{{$t($key)}}</a>
@endforeach
@if($hasSearch)<a class="mobile" href="/{{$lang}}/writing" data-search>{{$t('line19')}}</a>@endif
</nav>
<div class="tools">
@if($hasSearch)<a class="icon" href="/{{$lang}}/writing" data-search aria-label="{{$t('line19')}}"><svg viewBox="0 0 24 24"><path d="M18 10a8 8 0 1 1-16 0 8 8 0 1 1 16 0m-2 6 6 6"/></svg></a>@endif
<div class="toggle">@foreach(['id','en'] as $code)<a href="/{{$code}}@if($section!=='home')/{{$section}}{{$item?'/'.$item->slug:''}}{{request()->getQueryString()?'?'.request()->getQueryString():''}}@endif" class="{{$lang===$code?'active':''}}">{{strtoupper($code)}}</a>@endforeach</div>
<button class="burger icon" aria-controls="navigation" aria-expanded="false" aria-label="{{$t('menuLabel')}}"><svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
</div></header>
@if($hasSearch)
<dialog id="search"><form method="dialog"><button class="close" aria-label="{{$t('close')}}">×</button></form>
<form action="/{{$lang}}/writing"><h2>{{$t('line19')}}</h2><input autofocus type="search" name="q" aria-label="{{$t('line19')}}" placeholder="{{$t('line18')}}"><button class="btn">{{$t('line19')}} →</button></form></dialog>
@endif
@endif
<main>
@include($section==='home'?'home':'site')
</main>
@if($visible('footer'))
@php($city=$art(20))
<footer>
<div role="group" aria-label="{{$city['label'][$en]}}" class="sky {{$city['show']?'':'empty'}}" @if($city['asset']&&$city['show']) style="background-image:url(/illustration/{{(int)$city['asset']}})" @endif>
<h2>{{$t('connect')}}<span style="color:var(--blue)">.</span></h2>
<div class="filters">
@foreach($menu['links'] as $link)<a href="{{$link['url']}}">{{$link[$lang]}} ↗</a>@endforeach
@if(!$menu['links'])
@foreach($nav as $key=>$rank)
@unless(in_array($key,$menu['hidden']))<a href="/{{$lang}}/{{$key}}">{{$t($key)}} ↗</a>@endunless
@endforeach
@endif
</div>
@if($city['show']&&$visible('secret'))
<button class="secret" aria-label="{{$city['label'][$en]}}"></button>
<dialog id="ticket"><form method="dialog"><button class="close" aria-label="{{$t('close')}}">×</button></form><h2>{{$t('secret')}}</h2><p>{{$t('surprise')}}</p><a class="more" href="/{{$lang}}/writing">{{$t('line27')}} →</a></dialog>
@endif
</div>
<div class="street"><div class="foot wrap"><span>© {{now()->year}} {{$t('copyright')}}</span>
@if($labels['adminLink'])<a href="/cms">{{$t('admin')}}</a>@endif
@if($visible('night')&&$city['show'])<button id="night" data-day="☀ {{$t('day')}}" data-night="☾ {{$t('night')}}">☾ {{$t('night')}}</button>@endif
<a href="#top">{{$t('up')}} ↑</a></div></div>
</footer>
@endif
@php($music=$settings->get('music'))
@if($music['enabled']&&$music['track'])
@include('player')
@endif
</body></html>