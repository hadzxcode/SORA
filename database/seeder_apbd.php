<?php
// Isi tabel apbd_data dari nilai bawaan beranda. Aman dijalankan ulang.
require_once __DIR__ . '/../config/koneksi.php';
$APBD_SKIP_DB = true;
require __DIR__ . '/../data/beranda.php';

$db = db();
$st = $db->prepare('INSERT INTO apbd_data (tahun, kategori, urutan, label, target, realisasi)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE label = VALUES(label), target = VALUES(target), realisasi = VALUES(realisasi)');
$jumlah = 0;

foreach ($pendapatan as $tahun => $baris) {
    foreach ($baris as $i => $nilai) {
        $st->execute([
            (int) $tahun,
            'pendapatan',
            $i + 1,
            (string) ($labelSumbu[$i] ?? ('Bulan ' . ($i + 1))),
            $nilai[0],
            $nilai[1],
        ]);
        $jumlah++;
    }
}

foreach ($belanja as $tahun => $baris) {
    foreach ($baris as $i => $nilai) {
        $st->execute([
            (int) $tahun,
            'belanja',
            $i + 1,
            (string) ($namaUrusan[$i] ?? ('Urusan ' . ($i + 1))),
            $nilai[0],
            $nilai[1],
        ]);
        $jumlah++;
    }
}

echo "[OK] $jumlah baris APBD tersimpan (2024-2026).\n";
