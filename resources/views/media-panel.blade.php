<section id="media-hub">
<div class="headline"><div><h1>Pustaka media</h1><p id="media-summary">Unggah sekali dan pakai kembali di berbagai tulisan.</p></div>
<div class="file-actions">
<input type="file" multiple hidden id="browse-files" accept="image/png,image/jpeg,image/webp,video/mp4,video/webm">
<button type="button" class="btn" id="browse"><svg><use href="#ic-plus"/></svg>Unggah berkas</button>
@if(!request()->is('cms/media'))<button type="button" class="alt" id="exit-library">Tutup</button>@endif
</div></div>
<div class="media-controls">
<div class="media-tabs"><button data-type="all">Semua</button><button data-type="image">Gambar</button><button data-type="video">Video</button><button data-type="archive">Arsip</button></div>
<label class="lookup"><svg><use href="#ic-search"/></svg><input type="search" placeholder="Cari media…" aria-label="Cari media" id="find-file"></label>
<select aria-label="Penggunaan" id="used"><option value="">Semua penggunaan</option><option value="used">Sedang dipakai</option><option value="unused">Belum dipakai</option></select>
<select aria-label="Urutan" id="order-files"><option value="new">Terbaru</option><option value="old">Terlama</option><option value="title">Judul A–Z</option><option value="big">Terbesar</option></select>
</div>
<div id="feedback" role="status"></div>
<div class="media-layout">
<div class="media-files">
<div id="tiles"></div>
<div id="blank" class="panel" hidden><div class="empty-picture"><svg><use href="#ic-image"/></svg></div><h3></h3><p></p><button type="button" class="alt"></button></div>
<div class="pager" id="file-pages"><span id="amount"></span><button id="older">← Sebelumnya</button><button id="newer">Berikutnya →</button></div>
</div>
<aside class="panel" id="media-info" hidden>
<div class="row"><h3>Detail media</h3><button type="button" id="dismiss" aria-label="Tutup detail">✕</button></div>
<div id="file-preview"></div>
<strong id="filename"></strong><small id="file-facts"></small>
<form id="metadata">
<label>Judul<input name="title" maxlength="240" required></label>
<label id="image-alt">Teks alternatif<input name="alt" maxlength="500"></label>
<label>Keterangan<textarea name="caption" maxlength="500" rows="2"></textarea></label>
<small id="hint">Teks ini digunakan untuk penyisipan baru. Isi tulisan lama tetap sama.</small>
<div class="file-actions"><button class="btn" id="save-file">Simpan</button><a id="download" download>Unduh ↓</a></div>
</form>
<button class="btn" type="button" id="use-file" hidden>Gunakan media</button>
<div id="references"></div>
<button type="button" id="archive-file">Arsipkan</button>
</aside>
</div>
<div class="dropmsg" hidden>Lepas berkas di sini untuk mengunggah</div>
</section>