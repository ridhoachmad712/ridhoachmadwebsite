@if($section==='writing')
@section('part-heading')
<div class="archive-top">
@if($visible('title'))<h1>{{$label}}<span>.</span></h1>@endif
@if($visible('search'))<form class="archive-search">
<input type="hidden" name="topic" value="{{$filter}}">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 10a8 8 0 1 1-16 0 8 8 0 1 1 16 0m-2 6 6 6"/></svg>
<input type="search" name="q" value="{{$q}}" aria-label="{{$t('line19')}}" placeholder="{{$t('line18')}}">
<button class="btn">{{$t('line19')}}</button>
</form>@endif
</div>

@endsection
@section('part-filters')
<div class="categories">
@foreach([''=>$labels['all']]+$topics as $key=>$pair)
@continue(in_array($key,$layout['omit']))
<a href="/{{$lang}}/writing?{{http_build_query(['topic'=>$key,'q'=>$q])}}" @if($filter===$key) aria-current="true" @endif style="--spot:#{{['143eff','ff8353','ffda37','ff97c4','49dfbf','9974ff','ff8353','61beff','ffda37'][$loop->index%9]}}">{{$pair[$en]}}</a>
@endforeach
</div>

@endsection
@section('part-results')
@if($q!==''||$filter!=='')
<div class="results"><strong>{{$topics[$filter][$en]??$t('all')}} @if($q!=='') · “{{$q}}” @endif</strong><a class="more" href="/{{$lang}}/writing">{{$t('resetSearch')}} ×</a></div>
@endif

@endsection
@section('part-cards')
@if($entries->count())
@include('cards')
@endif
@endsection
@section('part-empty')
@if(!$entries->count())
<div class="empty-list"><div>@include('art',['i'=>22])</div><h3>{{$t('line28')}}</h3><a class="more" href="/{{$lang}}/writing">{{$t('line17')}} →</a></div>
@endif
@endsection

@elseif($section==='read')
@include('reader')
@else
@section('part-intro')
@php($picture=['now'=>11,'research'=>23,'about'=>10][$section])
<section class="wrap intro">
<div>
@if($visible('title'))<h1>{{$label}}<span>.</span></h1>@endif
@if($visible('description'))<div class="prose">{!! \App\ArticleContent::render($page?->body($lang)) !!}</div>@endif
@if($section==='about')
<div class="profile-links">@if($visible('primary'))<a class="btn" href="/{{$lang}}/{{$layout['primary']}}">{{$t('line27')}} {!! $arrow !!}</a>@endif @if($visible('secondary'))<a class="more" href="/{{$lang}}/{{$layout['secondary']}}">{{$t('line32')}} ↗</a>@endif</div>
@endif
</div>
@if($visible('picture')&&$art($picture)['show'])
<div class="illustration"><i class="spark"></i>@include('art',['i'=>$picture])<i class="spark"></i></div>
@endif
</section>
@include('academic')
@endsection

@if($section==='research')
@section('part-papers')
@if($entries->count())
<section class="wrap publications">
<h2><i class="spark"></i>{{$t('publications')}}</h2>
@foreach($entries as $entry)
<a class="paper" href="/{{$lang}}/read/{{$entry->slug}}">
@if($visible('year'))<small>{{$entry->sample?$t('line21'):($entry->publication_year??$entry->published_at->timezone('Asia/Makassar')->format('Y'))}}</small>@endif
<div>@if($portfolio['mode']!=='latest'&&in_array($entry->id,$portfolio['selected']))<small>{{$settings->get('focus')['headline'][$en]}}</small>@endif<h3>{{$entry->title($lang)}}</h3>
@if($visible('journal')&&$entry->journal)<strong>{{$entry->journal}}</strong>@endif
@if($visible('excerpt'))<p>{{Str::words($plain($entry),30,'…')}}</p>@endif</div><span>↗</span></a>
@endforeach
</section>
@endif
@endsection
@section('part-questions')
@if(!$entries->previousPageUrl()&&((!$entries->count()&&$portfolio['mode']!=='only')||$layout['mode']==='always'))
@php($s=$layout['module']??$settings->get('focus'))
<section class="wrap research questions">
<div><h2>{{$s['headline'][$en]}}</h2><p>{{$s['intro'][$en]}}</p></div>
<div>
@foreach(collect(range(0,2))->reject(fn($i)=>in_array($i,$s['omit'])) as $n)
<details class="topic" name="question" @if($loop->first) open @endif>
<summary data-n="0{{$loop->iteration}}"><h3>{{$s['title'.$n][$en]}}</h3></summary>
<p>{{$s['text'.$n][$en]}}</p></details>
@endforeach
</div></section>
@endif
@endsection
@section('part-empty')
@if(!$entries->count()&&!$entries->previousPageUrl())
<section class="wrap no-papers"><strong>{{$t('publications')}}</strong><p>{{$t('emptyResearch')}}</p></section>
@endif
@endsection

@elseif($section==='now')
@section('part-shelf')
@include('home.shelf')
@endsection
@section('part-notes')
@include('home.notes')
@endsection

@else
@section('part-interests')
@include('home.interests')
@endsection
@section('part-desk')
@include('home.desk')
@endsection

@endif
@endif
@if($section!=='read')
@section('part-pagination')
@if(in_array($section,['writing','research'])&&($entries->previousPageUrl()||$entries->nextPageUrl()))
<div class="wrap pagination">
@if($entries->previousPageUrl())<a class="btn white" href="{{$entries->previousPageUrl()}}">← {{$t('line29')}}</a>@endif
@if($entries->nextPageUrl())<a class="btn" href="{{$entries->nextPageUrl()}}">{{$t('line30')}} →</a>@endif
</div>
@endif
@endsection

@if($section==='writing')<section class="wrap archive">@endif
@foreach(array_keys($blockOrder) as $part)
@if($visible($part))
@yield('part-'.$part)
@endif
@endforeach
@if($section==='writing')</section>@endif
@endif