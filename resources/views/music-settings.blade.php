@php($tracks=$cfg->tracks())
<form method="post" action="/cms/settings/music" enctype="multipart/form-data" class="panel config music-config">@csrf
<div class="music-state"><span aria-hidden="true">♫</span><div><small>{{$values['enabled']&&$values['track']?'Aktif di situs':'Belum aktif'}}</small>
<h3>{{$values['title']?:'Tambahkan lagu pertama'}}</h3></div></div>
<p>Pilih satu lagu untuk seluruh halaman publik. Unggah musik milik Anda atau yang diizinkan untuk diputar di situs.</p>
<label>Lagu tersimpan<select name="track" id="track">
<option value="">Unggah lagu baru</option>
@foreach($tracks as $track=>$title)
<option value="{{$track}}" @selected($values['track']===$track)>{{$title}}</option>
@endforeach
</select></label>
<label>Unggah lagu baru<input type="file" name="file" accept=".mp3,.wav,.ogg,.m4a"></label>
<p>MP3, M4A, WAV atau OGG hingga 32 MB. Lagu baru akan dipilih setelah disimpan.</p>
<label>Judul lagu<input name="title" maxlength="140" value="{{$values['title']}}" placeholder="Gunakan nama berkas"></label>
<audio id="listen" controls preload="none" aria-label="Dengarkan pratinjau" hidden></audio>
<h3>Pemutaran</h3>
@foreach(['enabled'=>'Tampilkan pemutar di situs','autoplay'=>'Putar otomatis saat situs dibuka','loop'=>'Ulangi lagu setelah selesai'] as $key=>$label)
<input type="hidden" name="{{$key}}" value="0"><label><input type="checkbox" name="{{$key}}" value="1" @checked($values[$key])> {{$label}}</label>
@endforeach
<label>Volume awal · <output id="level"></output><input type="range" name="volume" min="1" max="100" value="{{$values['volume']}}"></label>
<p>Jika browser membatasi pemutaran otomatis, pengunjung dapat menekan Putar musik. Menonaktifkan pemutar tidak menghapus lagu tersimpan.</p>
@include('controls',['area'=>'music'])
</form>

<script defer src="/music-admin.js"></script>