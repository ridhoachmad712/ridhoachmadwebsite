<section class="wrap hero" id="hero"><i class="spark"></i><i class="spark"></i>
<div class="objects">
@foreach([[0,14,12,3,0,16],[13,33,10,24,4,14],[11,62,11,23,57,15],[81,9,11,46,12,20],[85,42,15,72,0,20],[78,62,10,78,44,15]] as $index=>[$x,$y,$w,$a,$b,$c])
@php
$obj=$art($index+1);
$target=$obj['target'];
if($portfolio['mode']!=='latest'&&str_starts_with($target,'writing?topic=')&&!in_array(substr($target,14),$activeTopics)){
$target=['writing?topic=game'=>'now#shelf0','writing?topic=music'=>'now#shelf1','writing?topic=tech'=>'now#shelf2'][$target]??'now';
}
@endphp
@if($obj['show'])
<a href="/{{$lang}}/{{$target}}" class="{{$obj['effect']}}" aria-label="{{$obj['label'][$en]}}" style="--x:{{$x}}%;--y:{{$y}}%;--w:{{$w}}%;--a:{{$a}}%;--b:{{$b}}%;--c:{{$c}}%;--d:-{{$index*.6}}s">@include('art',['i'=>$index+1])</a>
@endif
@endforeach
</div>
<h1>{{$home?->title($lang)}} <b>{{$t('accent')}}</b></h1>
@if($home)<p>{{$plain($home)}}</p>@endif
<div class="actions">
@if($visible('primary'))<a class="btn" href="/{{$lang}}/{{$sections['primary']}}">{{$t('line12')}} {!! $arrow !!}</a>@endif
@if($visible('secondary'))
@php($dest=$sections['secondary']==='random'?($random?'read/'.$random:'writing'):$sections['secondary'])
<a class="btn white" href="/{{$lang}}/{{$dest}}">
@if($sections['secondary']==='random')<svg viewBox="0 0 24 24"><path d="M3 6h3c5 0 7 12 12 12h3m-3-3 3 3-3 3M3 18h3q2 0 4-3m4-6q2-3 4-3h3m-3-3 3 3-3 3"/></svg>@endif
{{$t('line13')}}</a>
@endif
</div>
@if($sections['animation'])<button class="pause" data-stop="Ⅱ {{$t('line14')}}" data-start="▷ {{$t('line15')}}">Ⅱ {{$t('line14')}}</button>@endif
</section>