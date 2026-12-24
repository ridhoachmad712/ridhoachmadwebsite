@if(is_numeric($entry->cover))
@include('art',['i'=>(int)$entry->cover])
@elseif($entry->cover!=='none')
<img class="cover" src="/cover/{{$entry->id}}" alt="">
@endif