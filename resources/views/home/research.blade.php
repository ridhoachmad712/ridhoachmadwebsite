@include('academic')
@php($s=$settings->get('focus'))
@if($studies->count()||$portfolio['mode']==='latest')
<section class="wrap research block" id="research"><div><h2>{{$s['headline'][$en]}}</h2><p>{{$s['intro'][$en]}}</p>@if($studies->count())<a class="more" href="/{{$lang}}/research">{{$t('line17')}} ↗</a>@endif<div class="book">@include('art',['i'=>21])</div></div><div>
@foreach(($studies->count()?$studies:collect(range(0,2))->reject(fn($i)=>in_array($i,$s['omit']))) as $row)
@php($study=is_object($row))
<details name="research" class="topic" @if($loop->first) open @endif>
<summary data-n="0{{$loop->iteration}}"><h3>{{$study?$row->title($lang):$s['title'.$row][$en]}}</h3></summary>
@if($study)<small>{{$row->publication_year??$row->published_at->year}} @if($row->journal) · {{$row->journal}} @endif</small>@endif
<p>{{$study?Str::limit($plain($row),220):$s['text'.$row][$en]}}</p>
<a class="more" href="/{{$lang}}/{{$study?'read/'.$row->slug:'research'}}">{{$t('line32')}} ↗</a></details>
@endforeach
</div></section>
@endif
