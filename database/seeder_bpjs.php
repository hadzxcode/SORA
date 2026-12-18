<?php
// Seeder tambahan: 2 tagihan BPJS fiktif (lengkap dengan anggota keluarga dan NIK peserta). Jalankan SETELAH seeder.php:
//   http://localhost/sora/database/seeder_bpjs.php   atau   php database/seeder_bpjs.php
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
$idBpjs    = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'BPJS'")->fetchColumn();
if (!$idAdmin || !$idWarga || !$idBpjs) {
    exit("Jalankan database/seeder.php terlebih dahulu.\n");
}

// pengenal = nomor peserta 13 angka. Nominal hanya data simulasi (BPJS-06)
$tagihanBpjs = [
    [
        'nomor' => 'SORA-TGH-000005', 'pemilik' => $idWarga, 'pengenal' => '0001234567890', 'periode' => 'Okt-Des 2026',
        'jatuh_tempo' => '2026-10-10',
        'rinci' => [
            'no_kartu' => '0001234567890', 'nama_peserta' => 'Budi Santoso', 'nik_peserta' => '3319020202950002',
            'kelas_rawat' => 'Kelas II', 'jumlah_anggota' => 3,
            // iuran per anggota untuk seluruh periode tertunggak (3 bulan x Rp 100.000)
            'anggota' => [
                ['nama' => 'Budi Santoso', 'hubungan' => 'Kepala keluarga', 'iuran' => 300000],
                ['nama' => 'Ani Lestari', 'hubungan' => 'Istri/suami', 'iuran' => 300000],
                ['nama' => 'Dimas Santoso', 'hubungan' => 'Anak', 'iuran' => 300000],
            ],
        ],
        'komponen' => [
            ['Iuran Oktober 2026 (3 x Rp 100.000)', 300000, 'BPJS Kesehatan', 'pusat'],
            ['Iuran November 2026 (3 x Rp 100.000)', 300000, 'BPJS Kesehatan', 'pusat'],
            ['Iuran Desember 2026 (3 x Rp 100.000)', 300000, 'BPJS Kesehatan', 'pusat'],
        ],
    ],
    [
        'nomor' => 'SORA-TGH-000006', 'pemilik' => null, 'pengenal' => '0009876543210', 'periode' => 'Des 2026',
        'jatuh_tempo' => '2026-12-10',
        'rinci' => [
            'no_kartu' => '0009876543210', 'nama_peserta' => 'Siti Aminah', 'nik_peserta' => '3319036005980003',
            'kelas_rawat' => 'Kelas I', 'jumlah_anggota' => 1,
            'anggota' => [
                ['nama' => 'Siti Aminah', 'hubungan' => 'Kepala keluarga', 'iuran' => 150000],
            ],
        ],
        'komponen' => [
            ['Iuran Desember 2026 (1 x Rp 150.000)', 150000, 'BPJS Kesehatan', 'pusat'],
        ],
    ],
];

$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');

foreach ($tagihanBpjs as $t) {
    $cekT->execute([$t['nomor']]);
    if ($cekT->fetchColumn()) {
        // sudah ada: hanya lengkapi data rinci (anggota, NIK), pemilik dan status tagihan tidak disentuh
        $db->prepare('UPDATE tagihan SET data_rinci = ? WHERE nomor_tagihan = ?')
           ->execute([json_encode($t['rinci'], JSON_UNESCAPED_UNICODE), $t['nomor']]);
        echo "[PERBARUI] {$t['pengenal']} ({$t['periode']}): data rinci dilengkapi.\n";
        continue;
    }
    $total = array_sum(array_column($t['komponen'], 1));
    $tamT->execute([$t['pemilik'], $idBpjs, $idAdmin, $t['nomor'], $t['pengenal'], $t['periode'], $total, $t['jatuh_tempo'], json_encode($t['rinci'], JSON_UNESCAPED_UNICODE)]);
    $idT = (int) $db->lastInsertId();
    foreach ($t['komponen'] as $i => [$nama, $jumlah, $penerima, $tingkat]) {
        $tamK->execute([$idT, $nama, $jumlah, $penerima, $tingkat, $i + 1]);
    }
    echo "[OK] {$t['pengenal']} ({$t['periode']}) total Rp " . number_format($total, 0, ',', '.') . "\n";
}