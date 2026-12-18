<?php
// Seeder tambahan: 2 tagihan Pajak Usaha (PBJT makanan dan minuman) fiktif, langsung dengan pemilik.
// Jalankan SETELAH seeder.php dan seeder_siti.php:
//   http://localhost/sora/database/seeder_pajak_usaha.php   atau   php database/seeder_pajak_usaha.php
// Aman diulang: tagihan yang sudah ada tidak diubah.

require_once __DIR__ . '/../config/koneksi.php';

if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Seeder hanya dapat dijalankan dari localhost.');
}
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$db = db();
$cari = $db->prepare('SELECT id_pengguna FROM pengguna WHERE nik = ?');
$idAdmin = $idBudi = $idSiti = 0;
foreach (['idAdmin' => '3319010101900001', 'idBudi' => '3319020202950002', 'idSiti' => '3319036005980003'] as $var => $nik) {
    $cari->execute([$nik]);
    $$var = (int) $cari->fetchColumn();
}
$idUsaha = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'PAJAK_USAHA'")->fetchColumn();
if (!$idAdmin || !$idBudi || !$idSiti || !$idUsaha) {
    exit("Jalankan seeder.php dan seeder_siti.php terlebih dahulu.\n");
}

// Total = jumlah komponen tercatat (PU-06). Pengenal = NPWPD huruf besar tanpa tanda baca.
$tagihanUsaha = [
    [
        'nomor' => 'SORA-TGH-000020', 'pemilik' => $idBudi, 'pengenal' => 'P1001234519001', 'periode' => 'November 2026',
        'jatuh_tempo' => '2026-12-15',
        'rinci' => [
            'npwpd' => 'P.1.0012345.19.001', 'nama_usaha' => 'Warung Makan Sederhana', 'jenis_usaha' => 'Rumah makan',
            'alamat_usaha' => 'Jl. Sunan Kudus No. 12, Kudus', 'masa_pajak' => 'November 2026',
        ],
        'komponen' => [['PBJT makanan dan minuman (10% dari omzet Rp 25.000.000)', 2500000, 'Pemerintah Kabupaten/Kota', 'kabupaten']],
    ],
    [
        'nomor' => 'SORA-TGH-000021', 'pemilik' => $idSiti, 'pengenal' => 'P1002345619002', 'periode' => 'Oktober 2026',
        'jatuh_tempo' => '2026-11-15', // sudah lewat: ada denda
        'rinci' => [
            'npwpd' => 'P.1.0023456.19.002', 'nama_usaha' => 'Kedai Kopi Aminah', 'jenis_usaha' => 'Kafe',
            'alamat_usaha' => 'Jl. Menara No. 5, Kudus', 'masa_pajak' => 'Oktober 2026',
        ],
        'komponen' => [
            ['PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000, 'Pemerintah Kabupaten/Kota', 'kabupaten'],
            ['Denda', 24000, 'Pemerintah Kabupaten/Kota', 'kabupaten'],
        ],
    ],
];

$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');

foreach ($tagihanUsaha as $t) {
    $cekT->execute([$t['nomor']]);
    if ($cekT->fetchColumn()) {
        echo "[LEWAT] {$t['rinci']['npwpd']} ({$t['periode']}) sudah ada.\n";
        continue;
    }
    $total = array_sum(array_column($t['komponen'], 1));
    $tamT->execute([$t['pemilik'], $idUsaha, $idAdmin, $t['nomor'], $t['pengenal'], $t['periode'], $total, $t['jatuh_tempo'], json_encode($t['rinci'], JSON_UNESCAPED_UNICODE)]);
    $idT = (int) $db->lastInsertId();
    foreach ($t['komponen'] as $i => [$nama, $jumlah, $penerima, $tingkat]) {
        $tamK->execute([$idT, $nama, $jumlah, $penerima, $tingkat, $i + 1]);
    }
    echo "[OK] {$t['rinci']['nama_usaha']} ({$t['rinci']['npwpd']}) {$t['periode']}: Rp " . number_format($total, 0, ',', '.') . "\n";
}