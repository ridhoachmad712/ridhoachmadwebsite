@php($s=$layout['module']??$settings->get('desk'))
@php($deskArt=$art($section==='about'?28:19))
<section class="wrap desk" id="desk">
<div role="group" aria-label="{{$deskArt['label'][$en]}}" class="room {{$deskArt['show']?'':'empty'}}" @if($deskArt['asset']&&$deskArt['show']) style="background-image:url(/illustration/{{(int)$deskArt['asset']}});background-size:100% 100%;clip-path:none" @endif>
@foreach(collect(range(0,3))->reject(fn($i)=>in_array($i,$s['omit'])) as $n)
<button class="hot" aria-pressed="{{$loop->first?'true':'false'}}" aria-label="{{$s['title'.$n][$en]}}" style="--x:{{$s['x'.$n]}}%;--y:{{$s['y'.$n]}}%" data-hot="{{$n}}">{{$n+1}}</button>
@endforeach
</div>
<div><div class="eyebrow"><i class="spark"></i>{{$s['badge'][$en]}}</div><h2>{{$s['headline'][$en]}}</h2><p>{{$s['intro'][$en]}}</p>
<div class="info" aria-live="polite">
@foreach(collect(range(0,3))->reject(fn($i)=>in_array($i,$s['omit'])) as $n)
<div data-story="{{$n}}" @if(!$loop->first) hidden @endif><h3>0{{$n+1}} / {{$s['title'.$n][$en]}}</h3><p>{{$s['text'.$n][$en]}}</p></div>
@endforeach
</div></div></section>