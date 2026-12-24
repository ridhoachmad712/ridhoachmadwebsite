@if($entries->count()||!$featured||$featured->topic!=='research')
<section class="block wrap" id="latest"><div class="row"><h2><i class="spark"></i>{{$t('line16')}}</h2>
<a class="more" href="/{{$lang}}/writing">{{$t('line17')}} ↗</a></div>
<div class="trio articles">
@forelse($entries as $entry)
<a class="card" href="/{{$lang}}/read/{{$entry->slug}}">
@include('cover',['entry'=>$entry])
<div><small>{{$topics[$entry->topic][$en]}} · {{$entry->sample?$t('line21'):$entry->published_at->format('d.m.Y')}}</small>
<h3>{{$entry->title($lang)}}</h3><p>{{Str::words($plain($entry),15,'…')}}</p></div></a>
@empty
@if($featured)<a href="/{{$lang}}/read/{{$featured->slug}}">{{$featured->title($lang)}} →</a>@else<p>{{$t('line28')}}</p>@endif
@endforelse
</div></section>
@endif
