@php
$number=in_array($section,['writing','research'])?$entries->currentPage():1;
$seo=\App\SearchMetadata::build($lang,$section,$item,$page,$label,$labels,$portfolio,$number);
@endphp
<title>{{$seo['title']}}</title>
<meta name="description" content="{{$seo['description']}}">
@if($seo['indexable'])
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="{{$seo['canonical']}}">
@foreach($seo['links'] as $locale=>$href)
<link rel="alternate" hreflang="{{$locale}}" href="{{$href}}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{reset($seo['links'])}}">
<meta property="og:type" content="{{$item?'article':'website'}}">
<meta property="og:url" content="{{$seo['canonical']}}">
<meta property="og:title" content="{{$seo['title']}}">
<meta property="og:description" content="{{$seo['description']}}">
<meta property="og:site_name" content="{{$t('brand')}}">
<script type="application/ld+json">{!! json_encode($seo['schema'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) !!}</script>
@else
<meta name="robots" content="noindex,follow">
@endif