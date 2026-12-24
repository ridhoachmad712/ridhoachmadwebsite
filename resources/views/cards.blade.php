<div class="trio articles">
@foreach($entries as $entry)
<a class="card" href="/{{$lang}}/read/{{$entry->slug}}">
@if($visible('images'))
@if(($entry->topic==='notes'&&$visible('quote'))||$entry->cover==='none'||!$entry->cover)
@include('art',['i'=>$section==='writing'?29:30,'useQuote'=>$entry->topic==='notes'&&$visible('quote')])
@elseif(in_array((int)$entry->cover,[7,8,9])&&$art((int)$entry->cover)['show']&&!$art((int)$entry->cover)['asset'])
<span class="crop">@include('cover',['entry'=>$entry])</span>
@else
@include('cover',['entry'=>$entry])
@endif
@endif
<div>@if($visible('meta'))<small>{{$topics[$entry->topic][$en]}} · {{$entry->sample?$t('line21'):($entry->publication_year??$entry->published_at->timezone('Asia/Makassar')->format('d.m.Y'))}} {{$entry->language($lang)!==$lang?' · '.strtoupper($entry->language($lang)):''}}</small>@endif
<h3>{{$entry->title($lang)}}</h3>@if($visible('excerpt'))<p>{{$entry->journal?:Str::words($plain($entry),16,'…')}}</p>@endif</div>
</a>
@endforeach
</div>