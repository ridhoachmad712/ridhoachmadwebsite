@if($visible('progress')&&$visible('body'))<div id="progress"></div>@endif
@if(!$item->visible())<p class="wrap notice">{{$item->published_at?$t('scheduled'):$t('draft')}}</p>@endif
@if($item->language($lang)!==$lang)<p class="wrap notice">{{$t('line20')}}</p>@endif
@section('part-heading')
<div class="article-heading">
@if($visible('back'))<a class="more" href="/{{$lang}}/{{$active}}">← {{$t($active)}}</a>@endif
@if($visible('title'))<h1>{{$label}}</h1>@endif
<div class="article-meta">
@if($visible('topic'))<a href="/{{$lang}}/writing?topic={{$item->topic}}">{{$topics[$item->topic][$en]}}</a>@endif
@if($visible('date')&&($item->sample||$item->published_at))<span>{{$item->sample?$t('line21'):($item->publication_year??$item->published_at->timezone('Asia/Makassar')->format('d.m.Y'))}}</span>@endif
@if($visible('duration'))<span>{{max(1,ceil(str_word_count($plain($item))/210))}} {{$t('line22')}}</span>@endif
</div></div>
@endsection
@section('part-cover')
@include('cover',['entry'=>$item])
@endsection
@section('part-tools')
@if($visible('copy')||($visible('size')&&$visible('body')))
<div class="reader-column readtools">
@if($visible('size')&&$visible('body'))<button id="size" aria-pressed="false">{{$t('line25')}} A+</button>@endif
@if($visible('copy'))<button id="copy" data-ok="{{$t('line23')}}" aria-live="polite">{{$t('line24')}} ↗</button>@endif
</div>
@endif
@endsection
@section('part-body')
<div class="reader-column prose" lang="{{$item->language($lang)}}">{!! \App\ArticleContent::render($item->body($lang)) !!}</div>
@endsection
@section('part-source')
@if(($visible('journal')&&$item->journal)||($visible('link')&&$item->link))
<aside class="reader-column source">
@if($visible('journal')&&$item->journal)<p>{{$item->journal}}</p>@endif
@if($visible('link')&&$item->link)<a class="more" href="{{$item->link}}">{{$t('line26')}} ↗</a>@endif
</aside>
@endif
@endsection
@section('part-related')
@if($entries->count())
<section class="related">
<div class="row"><h2><i class="spark"></i>{{$t('moreReading')}}</h2><a class="more" href="/{{$lang}}/writing">{{$t('line17')}} ↗</a></div>
@include('cards')
</section>
@endif
@endsection
<article class="wrap reading">
@foreach(array_keys($blockOrder) as $part)
@if($visible($part))
@yield('part-'.$part)
@endif
@endforeach
</article>