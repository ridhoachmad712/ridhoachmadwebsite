<aside class="music-dock" aria-label="{{$en?'Site music':'Musik situs'}}">
<audio id="site-track" preload="none" src="/music/{{$music['track']}}" data-auto="{{(int)$music['autoplay']}}" @if($music['loop']) loop @endif></audio>
<button type="button" id="play-track" data-play="{{$en?'Play music':'Putar musik'}}" data-pause="{{$en?'Pause music':'Jeda musik'}}" data-error="{{$en?'Audio unavailable':'Audio tidak tersedia'}}">
<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M9 18V5l11-2v13M9 18a3 3 0 1 1-3-3h3M20 16a3 3 0 1 1-3-3h3"/></svg>
<span aria-live="polite">{{$en?'Play music':'Putar musik'}}</span></button>
<button type="button" id="volume-toggle" aria-label="{{$en?'Volume and song':'Volume dan lagu'}}" aria-expanded="false" aria-controls="audio-panel">•••</button>
<div id="audio-panel" hidden><strong>{{$music['title']}}</strong>
<label>Volume<input id="music-volume" type="range" min="0" max="100" value="{{$music['volume']}}"></label></div>
</aside>
<script defer src="/player.js"></script>