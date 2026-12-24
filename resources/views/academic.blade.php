@if(in_array($section,$portfolio['places'])&&array_filter($portfolio['profiles']))
<section class="academic wrap" id="academic">
<div class="byline"><div class="eyebrow"><i class="spark"></i>{{$portfolio['title'][$en]}}</div>
@if($portfolio['name'])<h2>{{$portfolio['name']}}</h2>@endif
<p>{{$portfolio['affiliation'][$en]}}</p></div>
<div class="profiles">
@foreach($settings::PROFILES as $key=>$label)
@if($portfolio['profiles'][$key])
<a href="{{$portfolio['profiles'][$key]}}" target="_blank" rel="noopener noreferrer" class="network {{$key}}"><i aria-hidden="true"></i>{{$label}} <span>↗</span></a>
@endif
@endforeach
</div>
</section>
@endif