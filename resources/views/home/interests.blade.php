<section class="wrap interests" id="interests"><h3>{{$t('interests')}}</h3><div class="tags">
@foreach(array_replace(array_flip(['marketing','tech','game','film','music','research','notes','other']),$topics) as $key=>$pair)
@continue(!is_array($pair)||in_array($key,$sections['omit']))
@php
$n=$loop->index%7;
$jump=['game'=>0,'music'=>1,'tech'=>2,'film'=>3][$key]??null;
$href='/'.$lang.'/writing?topic='.$key;
if($portfolio['mode']!=='latest'&&!in_array($key,$activeTopics)){
if($jump!==null){$href='/'.$lang.'/now#shelf'.$jump;}
elseif($key==='marketing'){$href='/'.$lang.'/research';}
else{continue;}
}
@endphp
<a href="{{$href}}" style="--t:#{{['86d6ff','ffda37','49dfbf','ff8353','bea3ff','ff97c4','86d6ff'][$n]}}"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$settings->icons[[0,1,3,4,5,6,2][$n]]}}"/></svg>{{$pair[$en]}}</a>
@endforeach
</div></section>