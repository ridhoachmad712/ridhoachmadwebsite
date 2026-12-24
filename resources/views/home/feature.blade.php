@if($featured)
<section class="wrap feature" id="feature">
@if($featured->cover!=='none'&&(!is_numeric($featured->cover)||$art((int)$featured->cover)['show']))
<div class="scene {{(int)$featured->cover===7?'game':''}}">@include('cover',['entry'=>$featured])<small class="label">{{$topics[$featured->topic][$en]}}</small></div>
@endif
<div class="copy"><div class="eyebrow"><i class="spark"></i>{{$t('pick')}} @if($featured->sample) · {{$t('line21')}} @endif</div>
<h2 @if($featured->topic==='research') class="research-heading" @endif>{{$featured->title($lang)}}</h2><p>{{Str::words($plain($featured),18,'…')}}</p>
<a class="btn dark" href="/{{$lang}}/read/{{$featured->slug}}">{{$t($featured->topic==='research'?'line32':'line27')}} {!! $arrow !!}</a></div>
</section>
@endif