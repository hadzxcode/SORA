<?php
// Seeder Pajak Reklame: 13 tagihan fiktif per warga (Budi & Siti), langsung dengan pemilik.
// Jalankan SETELAH seeder.php dan seeder_siti.php:
//   http://localhost/sora/database/seeder_pajak_reklame.php   atau   php database/seeder_pajak_reklame.php
// Aman diulang: nomor tagihan yang sudah ada dilewati, tidak digandakan.
// Catatan: pengenal = nomor izin huruf besar tanpa tanda baca (sama seperti NPWPD),
// sedangkan nomor izin yang tampil di halaman memakai format RKL-2026-0001.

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
$idReklame = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'PAJAK_REKLAME'")->fetchColumn();
if (!$idAdmin || !$idBudi || !$idSiti || !$idReklame) {
    exit("Jalankan seeder.php dan seeder_siti.php terlebih dahulu.\n");
}

$jenis = [
    ['Billboard',  '4 m x 8 m',  45000000],
    ['Baliho',     '3 m x 6 m',  30000000],
    ['Megatron',   '3 m x 5 m',  60000000],
    ['Neon Box',   '1 m x 2 m',  12000000],
    ['Wall Sign',  '2 m x 3 m',  18000000],
    ['Standing Sign', '1 m x 1,5 m', 9000000],
    ['Videotron',  '2 m x 4 m',  55000000],
    ['Spanduk',    '1 m x 4 m',   6000000],
    ['Umbul-umbul','0,6 m x 3 m', 4500000],
    ['Kain Rentang', '1 m x 5 m', 7500000],
    ['Reklame Kendaraan', '1 m x 2 m', 10000000],
    ['Balon Udara', 'Diameter 2 m', 15000000],
    ['Layar LED',  '2 m x 3 m',  40000000],
];
$lokasi = [
    'Jl. Jenderal Sudirman No. 12, Kudus',
    'Jl. Ahmad Yani No. 8, Kudus',
    'Jl. Sunan Kudus No. 21, Kudus',
    'Jl. Pemuda No. 5, Kudus',
    'Jl. Sosrokartono No. 17, Kudus',
    'Jl. Kudus-Pati KM 4, Kudus',
    'Jl. Lingkar Utara, Kudus',
    'Alun-alun Simpang Tujuh, Kudus',
    'Jl. Menara No. 3, Kudus',
    'Jl. Mlr. Ariwibowo No. 9, Kudus',
];
$jatuhTempo = [
    '2026-11-30', '2026-12-10', '2026-12-20', '2026-12-31', '2027-01-10',
    '2027-01-25', '2027-02-05', '2027-02-20', '2027-03-05', '2027-03-20',
    '2027-04-05', '2027-04-20', '2027-05-05',
];
$warga = [[$idBudi, 'Budi Santoso'], [$idSiti, 'Siti Aminah']];

$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');

$no = 30;
$urutIzin = 0;
foreach ($warga as [$idWarga, $nama]) {
    $namaDepan = explode(' ', $nama)[0];
    for ($i = 0; $i < count($jenis); $i++) {
        [$jenisReklame, $ukuran, $nilaiSewa] = $jenis[$i];
        $urutIzin++;
        $nomorIzin = 'RKL-2026-' . str_pad((string) $urutIzin, 4, '0', STR_PAD_LEFT);
        $pengenal = preg_replace('/[^A-Z0-9]/', '', strtoupper($nomorIzin));
        $nomor = 'SORA-TGH-' . str_pad((string) $no++, 6, '0', STR_PAD_LEFT);
        $pajak = (int) round($nilaiSewa * 0.10);
        $komponen = [[
            'Pajak reklame (10% dari nilai sewa Rp ' . number_format($nilaiSewa, 0, ',', '.') . ')',
            $pajak, 'Pemerintah Kabupaten/Kota', 'kabupaten',
        ]];
        $jatuh = $jatuhTempo[$i];
        if ($jatuh < '2026-12-15') {
            $komponen[] = ['Denda', (int) round($pajak * 0.02), 'Pemerintah Kabupaten/Kota', 'kabupaten'];
        }

        $cekT->execute([$nomor]);
        if ($cekT->fetchColumn()) {
            echo "[LEWAT] $nomor ($nomorIzin) sudah ada.\n";
            continue;
        }
        $rinci = [
            'nomor_izin'          => $nomorIzin,
            'nama_pemilik'        => $nama,
            'jenis_reklame'       => $jenisReklame,
            'lokasi'              => $lokasi[$i % count($lokasi)] . ' (data simulasi)',
            'ukuran'              => $ukuran,
            'masa_berlaku_mulai'  => '2026-01-01',
            'masa_berlaku_akhir'  => '2026-12-31',
        ];
        $total = array_sum(array_column($komponen, 1));
        $tamT->execute([$idWarga, $idReklame, $idAdmin, $nomor, $pengenal, 'Tahun 2026', $total, $jatuh, json_encode($rinci, JSON_UNESCAPED_UNICODE)]);
        $idT = (int) $db->lastInsertId();
        foreach ($komponen as $u => [$namaK, $jumlah, $penerima, $tingkat]) {
            $tamK->execute([$idT, $namaK, $jumlah, $penerima, $tingkat, $u + 1]);
        }
        echo "[OK] $nomor | $nomorIzin | $jenisReklame | $nama ($namaDepan): Rp " . number_format($total, 0, ',', '.') . "\n";
    }
}
echo "\nTotal tagihan Pajak Reklame sekarang: " . $db->query("SELECT COUNT(*) FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul WHERE m.kode_modul = 'PAJAK_REKLAME'")->fetchColumn() . "\n";
echo "Total seluruh tagihan: " . $db->query('SELECT COUNT(*) FROM tagihan')->fetchColumn() . "\n";
