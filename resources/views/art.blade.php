@php($slot=app(\App\SiteSettings::class)->get('art'.$i))
@if($slot['show']||($demo??false))
@if($slot['asset']&&!($demo??false))
<img class="custom-art {{$i===0?'avatar':(in_array($i,[7,8,9,12,13,14])?'cover':'')}}" src="/illustration/{{$slot['asset']}}" alt="{{($i>=1&&$i<=6)?'':$slot['label'][$en??0]}}">
@else
@php($i=\App\SiteSettings::PAGE_ART[$i]??$i)
@if(in_array($i,[29,30]))
<span class="type-cover" aria-hidden="true">@if($useQuote??true)“@else<i class="spark"></i>@endif</span>
@elseif($i>=12&&$i<=20)
<span role="img" aria-label="{{$slot['label'][$en??0]}}" class="piece piece-{{$i}} {{$i<=14?'cover':''}}"></span>
@else
@include('sprite',['i'=>[10=>1,11=>4,21=>2][$i]??$i])
@endif
@endif
@endif