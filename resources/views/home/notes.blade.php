@if($notes->count())
<section class="quote" id="notes"><div class="wrap"><div class="eyebrow"><i class="spark"></i>{{$t('line31')}}</div>
<div><div aria-live="polite">
@foreach($notes as $note)
<h2 data-note @if(!$loop->first) hidden @endif><a href="/{{$lang}}/read/{{$note->slug}}">“{{Str::limit($plain($note),190)}}”</a></h2>
@endforeach</div>
@if($notes->count()>1)
<div class="row"><button data-step="-1" aria-label="{{$t('line29')}}"><span style="display:flex;rotate:180deg">{!! $arrow !!}</span></button>
<button data-step="1" aria-label="{{$t('line30')}}">{!! $arrow !!}</button><small id="count">01 / {{sprintf('%02d',$notes->count())}}</small></div>
@endif
</div></div></section>
@endif