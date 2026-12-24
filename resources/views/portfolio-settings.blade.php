<div class="page-tools"><a href="/cms/edit?topic=research">+ Tambah riset</a><a href="/cms?tab=research">Sunting publikasi</a><a href="/id/research" target="_blank" rel="noopener">Lihat halaman riset ↗</a></div>
<form method="post" action="/cms/settings/portfolio" class="panel config page-config">@csrf
<h3>Identitas peneliti</h3>
<label>Nama pada publikasi<input name="name" maxlength="110" value="{{old('name',$values['name'])}}"></label>
@foreach(['title'=>'Judul bagian','affiliation'=>'Afiliasi'] as $field=>$caption)
<div class="pair">@foreach(['ID','EN'] as $i=>$lang)
<label>{{$caption}} · {{$lang}}<input name="{{$field}}[{{$i}}]" value="{{old($field.'.'.$i,$values[$field][$i])}}" @required($field==='title')></label>
@endforeach</div>
@endforeach
<h3>Tautan profil</h3>
<p>Gunakan tautan HTTPS langsung ke profil penulis. Kolom yang kosong tidak muncul di situs.</p>
@foreach($cfg::PROFILES as $id=>$label)
<label>{{$label}}<input type="url" name="profiles[{{$id}}]" placeholder="https://" value="{{old('profiles.'.$id,$values['profiles'][$id])}}"></label>
@endforeach
<strong>Tampilkan profil di</strong>
<div class="switches">
@foreach(['home'=>'Beranda','research'=>'Riset','about'=>'Tentang saya'] as $location=>$label)
<label><input type="checkbox" name="places[]" value="{{$location}}" @checked(in_array($location,old('places',$values['places'])))> {{$label}}</label>
@endforeach</div>
<h3>Riset pilihan</h3>
<label>Tampilan<select name="mode">
@foreach(['latest'=>'Otomatis · tiga terbaru di beranda, semua di Riset','picked'=>'Pilihan di beranda, dahulukan pilihan di Riset','only'=>'Hanya pilihan di beranda dan Riset'] as $mode=>$label)
<option value="{{$mode}}" @selected(old('mode',$values['mode'])===$mode)>{{$label}}</option>
@endforeach
</select></label>
<p>Centang hingga 12 publikasi terbit dan atur urutannya. Angka terkecil tampil lebih dahulu. Tulisan yang tidak dipilih tetap tersedia di arsip dan melalui tautan langsung.</p>
@php($picks=old('selected',$values['selected']))
@forelse($choices->sortBy(fn($row)=>in_array($row->id,$picks)?array_search($row->id,$picks):999) as $row)
<div class="part-row">
<input name="rank[{{$row->id}}]" type="number" min="1" max="999" aria-label="Urutan publikasi {{$row->id}}" value="{{old('rank.'.$row->id,$loop->iteration)}}">
<label><input type="checkbox" name="selected[]" value="{{$row->id}}" @checked(in_array($row->id,$picks))> {{$row->title('id')}} · {{$row->publication_year??$row->published_at->year}}</label>
<a href="/cms/edit/{{$row->id}}">Sunting ↗</a>
</div>
@empty
<p>Terbitkan tulisan dengan kategori Riset untuk menambahkannya ke daftar ini.</p>
@endforelse
@include('controls',['area'=>'portfolio'])
</form><script defer src="/settings.js"></script>