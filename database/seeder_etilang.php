<?php
// Seeder tambahan: 2 tagihan e-Tilang fiktif. Jalankan SETELAH seeder.php:
//   http://localhost/sora/database/seeder_etilang.php   atau   php database/seeder_etilang.php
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
$idAdmin = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE nik = '3319010101900001'")->fetchColumn();
$idWarga = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE nik = '3319020202950002'")->fetchColumn();
$idEt    = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'ETILANG'")->fetchColumn();
if (!$idAdmin || !$idWarga || !$idEt) {
    exit("Jalankan database/seeder.php terlebih dahulu.\n");
}

// pengenal = nomor tilang huruf besar tanpa tanda baca (pencarian cepat)
$tagihanTilang = [
    [
        'nomor' => 'SORA-TGH-000003', 'pemilik' => $idWarga, 'pengenal' => 'TLG20260001', 'periode' => '2026',
        'jatuh_tempo' => '2026-12-20',
        'rinci' => [
            'jenis_tilang' => 'di_tempat', 'nomor_tilang' => 'TLG-2026-0001', 'nama_pelanggar' => 'Budi Santoso',
            'nomor_polisi' => 'K 1234 AB', 'jenis_pelanggaran' => 'Tidak memakai helm standar nasional',
            'pasal' => 'Pasal 291 ayat (1) UU 22/2009', 'lokasi_kejadian' => 'Jl. Jenderal Sudirman, Kudus',
            'tanggal_pelanggaran' => '2026-12-05', 'barang_bukti' => 'SIM C', 'kejaksaan_negeri' => 'Kejaksaan Negeri Kudus',
        ],
        'komponen' => [
            ['Denda tilang', 250000, 'Kas Negara (PNBP)', 'pusat'],
            ['Biaya perkara', 30000, 'Kas Negara (PNBP)', 'pusat'],
        ],
    ],
    [
        'nomor' => 'SORA-TGH-000004', 'pemilik' => null, 'pengenal' => 'ETLE20260002', 'periode' => '2026',
        'jatuh_tempo' => '2026-12-25', // ETLE: 15 hari sejak tanggal pelanggaran
        'rinci' => [
            'jenis_tilang' => 'etle', 'nomor_tilang' => 'ETLE-2026-0002', 'nama_pelanggar' => 'Siti Aminah',
            'nomor_polisi' => 'K 5678 CD', 'jenis_pelanggaran' => 'Menerobos lampu lalu lintas merah',
            'pasal' => 'Pasal 287 ayat (2) UU 22/2009', 'lokasi_kejadian' => 'Simpang Tujuh, Kudus',
            'tanggal_pelanggaran' => '2026-12-10', 'barang_bukti' => 'STNK', 'kejaksaan_negeri' => 'Kejaksaan Negeri Kudus',
        ],
        'komponen' => [
            ['Denda tilang', 500000, 'Kas Negara (PNBP)', 'pusat'], // tanpa biaya perkara: komponen tampil hanya bila tercatat (ET-06)
        ],
    ],
];

$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');

foreach ($tagihanTilang as $t) {
    $cekT->execute([$t['nomor']]);
    if ($cekT->fetchColumn()) {
        echo "[LEWAT] {$t['rinci']['nomor_tilang']} sudah ada.\n";
        continue;
    }
    $total = array_sum(array_column($t['komponen'], 1));
    $tamT->execute([$t['pemilik'], $idEt, $idAdmin, $t['nomor'], $t['pengenal'], $t['periode'], $total, $t['jatuh_tempo'], json_encode($t['rinci'])]);
    $idT = (int) $db->lastInsertId();
    foreach ($t['komponen'] as $i => [$nama, $jumlah, $penerima, $tingkat]) {
        $tamK->execute([$idT, $nama, $jumlah, $penerima, $tingkat, $i + 1]);
    }
    echo "[OK] {$t['rinci']['nomor_tilang']} ({$t['rinci']['jenis_tilang']}) total Rp " . number_format($total, 0, ',', '.') . "\n";
}