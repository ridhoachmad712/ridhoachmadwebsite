@php($s=$layout['module']??$settings->get('shelf'))
<section class="block wrap now" id="shelf"><div><div class="eyebrow"><span class="dot"></span>{{$s['badge'][$en]}}</div>
<h2>{{$s['headline'][$en]}}</h2><p>{{$s['intro'][$en]}}</p></div>
<div class="trio">
@foreach(range(0,3) as $n)
@continue(in_array($n,$s['omit']))
<div><button class="sleeve" data-dialog="shelf{{$n}}">@include('art',['i'=>($section==='now'?24:15)+$n])<small>{{$s['label'.$n][$en]}}</small><h3>{{$s['title'.$n][$en]}}</h3></button>
<dialog id="shelf{{$n}}"><form method="dialog"><button class="close" aria-label="{{$t('close')}}">×</button></form><small class="toplabel">{{$s['label'.$n][$en]}}</small><h2>{{$s['title'.$n][$en]}}</h2><p>{{$s['text'.$n][$en]}}</p></dialog></div>
@endforeach
</div></section>