<dialog id="insert" aria-labelledby="insert-title">
<form id="insert-form">
<div class="row"><h2 id="insert-title">Sisipkan</h2><button type="button" data-close aria-label="Tutup">✕</button></div>
<div id="media-options"><button type="button" id="choose-library" class="alt">Pilih dari pustaka media</button><div id="chosen-name"></div>
<label>Unggah dari perangkat<input type="file" name="upload"></label>
<small id="restrictions"></small>
</div>
<label><span id="url-label">URL</span><input name="url" type="text" placeholder="https://" autocomplete="off"></label>
<div id="link-options">
<label>Teks tautan<input name="label" maxlength="500"></label>
<label><input type="checkbox" name="newtab"> Buka di tab baru</label></div>
<div id="figure-options">
<label id="alt-label">Teks alternatif<input name="alternative" placeholder="Deskripsikan gambar untuk pembaca layar"></label>
<label>Keterangan<input name="caption" maxlength="500" placeholder="Opsional"></label>
<label>Ukuran<select name="size"><option value="wide">Lebar penuh</option><option value="medium">Sedang · 75%</option><option value="small">Kecil · 50%</option></select></label>
</div>
<div id="problem" role="alert"></div>
<div class="insert-buttons"><button type="button" id="remove">Hapus</button><button type="button" class="alt" data-close>Batal</button><button type="submit" class="btn">Sisipkan</button></div>
</form></dialog>