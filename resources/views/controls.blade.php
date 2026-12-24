<div class="savebar">
<button class="btn" name="operation" value="save">Simpan</button>
@if(isset($history[$area]))
<button type="submit" name="operation" formnovalidate value="undo" onclick="return confirm('Kembalikan pengaturan ini ke versi sebelumnya?')">Urungkan</button>
<button type="submit" name="operation" formnovalidate value="reset" onclick="return confirm('Pulihkan bawaan untuk bagian ini?')">Pulihkan bawaan</button>
@endif
</div>