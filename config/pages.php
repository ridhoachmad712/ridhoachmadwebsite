<?php

return [
    'writing' => [
        'name' => 'Tulisan',
        'blocks' => ['heading' => 'Judul dan pencarian', 'filters' => 'Kategori', 'results' => 'Ringkasan filter', 'cards' => 'Daftar tulisan', 'empty' => 'Hasil kosong', 'pagination' => 'Navigasi halaman'],
        'options' => ['title' => 'Judul', 'search' => 'Kolom pencarian', 'images' => 'Sampul kartu', 'meta' => 'Kategori dan tanggal', 'excerpt' => 'Cuplikan tulisan', 'quote' => 'Tanda kutip untuk catatan'],
        'labels' => ['writing', 'line18', 'line19', 'all', 'resetSearch', 'line28', 'line17', 'line21', 'line29', 'line30'],
        'art' => [22, 29], 'limit' => 9, 'categories' => true,
    ],
    'read' => [
        'name' => 'Detail artikel',
        'blocks' => ['heading' => 'Judul dan informasi artikel', 'cover' => 'Sampul', 'tools' => 'Alat baca', 'body' => 'Isi artikel', 'source' => 'Jurnal dan sumber', 'related' => 'Baca juga'],
        'options' => ['progress' => 'Indikator progres', 'back' => 'Tautan kembali', 'title' => 'Judul', 'topic' => 'Kategori', 'date' => 'Tanggal atau penanda contoh', 'duration' => 'Durasi baca', 'size' => 'Pengaturan ukuran teks', 'copy' => 'Salin tautan', 'journal' => 'Nama jurnal', 'link' => 'Tautan sumber', 'images' => 'Sampul rekomendasi', 'meta' => 'Informasi rekomendasi', 'excerpt' => 'Cuplikan rekomendasi', 'quote' => 'Tanda kutip untuk catatan'],
        'labels' => ['line20', 'line21', 'line22', 'line23', 'line24', 'line25', 'line26', 'moreReading', 'line17'],
        'art' => [30], 'limit' => 3,
    ],
    'research' => [
        'name' => 'Riset',
        'blocks' => ['intro' => 'Pengantar', 'questions' => 'Sorotan dan pertanyaan', 'papers' => 'Daftar publikasi', 'empty' => 'Publikasi kosong', 'pagination' => 'Navigasi halaman'],
        'options' => ['title' => 'Judul', 'description' => 'Isi pengantar', 'picture' => 'Ilustrasi', 'year' => 'Tahun publikasi', 'journal' => 'Nama jurnal', 'excerpt' => 'Ringkasan'],
        'labels' => ['publications', 'emptyResearch', 'line21', 'line29', 'line30'],
        'module' => 'focus', 'art' => [23], 'limit' => 9,
    ],
    'now' => [
        'name' => 'Kini',
        'blocks' => ['intro' => 'Pengantar', 'shelf' => 'Rak saya', 'notes' => 'Catatan singkat'],
        'options' => ['title' => 'Judul', 'description' => 'Isi pengantar', 'picture' => 'Ilustrasi'],
        'labels' => ['line31', 'line29', 'line30'],
        'module' => 'shelf', 'art' => [11, 24, 25, 26, 27], 'limit' => 3,
    ],
    'about' => [
        'name' => 'Tentang saya',
        'blocks' => ['intro' => 'Profil', 'interests' => 'Minat dan kategori', 'desk' => 'Meja digital'],
        'options' => ['title' => 'Judul', 'description' => 'Isi profil', 'picture' => 'Ilustrasi', 'primary' => 'Tombol utama', 'secondary' => 'Tombol kedua'],
        'labels' => ['line27', 'line32', 'interests'],
        'module' => 'desk', 'art' => [10, 28], 'categories' => true,
    ],
];
