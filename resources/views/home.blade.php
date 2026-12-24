@foreach($positions as $block=>$position)
@continue(!$visible($block))
@include('home.'.$block)
@endforeach