<?php
// Seeder khusus Pajak Reklame. Jalankan sekali dari browser:
// http://localhost/SORA/database/seeder_reklame.php
// atau dari CLI: php database/seeder_reklame.php
require_once __DIR__ . '/../config/koneksi.php';

$db = db();

// 1) Pastikan modul PAJAK_REKLAME ada
$db->exec("INSERT IGNORE INTO modul_tagihan (kode_modul, nama_modul, kelompok, status_aktif)
           VALUES ('PAJAK_REKLAME', 'Pajak Reklame', 'pajak', 1)");
$idModul = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'PAJAK_REKLAME'")->fetchColumn();

// 2) Cari admin (untuk kolom dibuat_oleh, wajib FK)
$idAdmin = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE role = 'admin' LIMIT 1")->fetchColumn();
if (!$idAdmin) {
    exit("Belum ada admin di tabel pengguna. Buat dulu satu akun admin.\n");
}

// 3) Cari warga (pemilik tagihan)
$warga = $db->query("SELECT id_pengguna, nama_lengkap FROM pengguna WHERE role = 'masyarakat'")->fetchAll();
if (!$warga) {
    exit("Belum ada warga di tabel pengguna.\n");
}

// 4) Data contoh reklame — 3 jenis per warga
$jenis = [
    ['Billboard',  '4m x 8m',  1_500_000, 'Jl. Ahmad Yani'],
    ['Baliho',     '3m x 5m',    900_000, 'Jl. Sunan Muria'],
    ['Neon Box',   '1m x 2m',    350_000, 'Jl. Kudus-Pati'],
];

$baru = 0;
foreach ($warga as $w) {
    foreach ($jenis as $i => [$jenisReklame, $ukuran, $total, $lokasi]) {
        $urut = $i + 1;
        $nomorIzin = sprintf('RKL-2026-%04d', $w['id_pengguna'] * 10 + $urut);
        $pengenal  = preg_replace('/[^A-Z0-9]/', '', strtoupper($nomorIzin)); // RKL202600XX
        $nomorTagihan = 'TAG-' . $pengenal;

        // Lewati kalau sudah ada (idempoten)
        $cek = $db->prepare("SELECT 1 FROM tagihan WHERE nomor_tagihan = ?");
        $cek->execute([$nomorTagihan]);
        if ($cek->fetchColumn()) {
            continue;
        }

        $rinci = [
            'nomor_izin'         => $nomorIzin,
            'nama_pemilik'       => $w['nama_lengkap'],
            'jenis_reklame'      => $jenisReklame,
            'lokasi'             => $lokasi,
            'ukuran'             => $ukuran,
            'masa_berlaku_mulai' => '2026-01-01',
            'masa_berlaku_akhir' => '2026-12-31',
        ];

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO tagihan
                (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode,
                 total_tagihan, jatuh_tempo, status, data_rinci)
                VALUES (?, ?, ?, ?, ?, '2026', ?, '2026-12-31', 'belum_bayar', ?)")
               ->execute([
                   $w['id_pengguna'],
                   $idModul,
                   $idAdmin,
                   $nomorTagihan,
                   $pengenal,
                   $total,
                   json_encode($rinci, JSON_UNESCAPED_UNICODE),
               ]);
            $idTagihan = (int) $db->lastInsertId();

            // Komponen: pajak (80%) + biaya pendaftaran (sisanya)
            $pajak = (int) round($total * 0.8);
            $biaya = $total - $pajak;
            $db->prepare("INSERT INTO komponen_tagihan
                (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan)
                VALUES (?, ?, ?, 'Kas Daerah', 'kabupaten', 1)")
               ->execute([$idTagihan, 'Pajak Reklame (' . $jenisReklame . ')', $pajak]);
            $db->prepare("INSERT INTO komponen_tagihan
                (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan)
                VALUES (?, ?, ?, 'Kas Daerah', 'kabupaten', 2)")
               ->execute([$idTagihan, 'Biaya pendaftaran', $biaya]);

            $db->commit();
            $baru++;
        } catch (Throwable $ex) {
            $db->rollBack();
            echo "GAGAL $nomorTagihan: " . $ex->getMessage() . "\n";
        }
    }
}

echo "Selesai. $baru tagihan reklame baru dibuat.\n";