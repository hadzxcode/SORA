<?php
// Laporan contoh untuk mencoba moderasi di dashboard admin. Tidak berisi password.
require_once __DIR__ . '/../config/koneksi.php';
$db = db();

$id = [];
$st = $db->prepare('SELECT id_pengguna FROM pengguna WHERE nik = ?');
foreach (['3319020202950002' => 'budi', '3319036005980003' => 'siti'] as $nik => $kunci) {
    $st->execute([$nik]);
    $id[$kunci] = (int) $st->fetchColumn();
}
if (!$id['budi'] || !$id['siti']) {
    exit("Jalankan seeder.php dan seeder_siti.php terlebih dahulu.\n");
}

$contoh = [
    ['SORA-LAP-0001', $id['budi'], 'pengaduan', 'Lampu jalan mati di RT 02',
     'Lampu di Jalan Merdeka depan balai desa sudah mati selama tiga hari. Mohon diperiksa.', 'diverifikasi', null],
    ['SORA-LAP-0002', $id['budi'], 'aspirasi', 'Penambahan tempat sampah',
     'Mohon penambahan tempat sampah di dekat pasar tradisional agar lingkungan lebih bersih.', 'diproses', 'Sudah diteruskan ke dinas terkait.'],
    ['SORA-LAP-0003', $id['siti'], 'pertanyaan', 'Cara pengajuan SKTM',
     'Saya ingin bertanya dokumen apa saja yang disiapkan untuk pengajuan SKTM.', 'selesai', 'Silakan buka menu Pemberkasan, lalu pilih SKTM.'],
    ['SORA-LAP-0004', $id['siti'], 'lainnya', 'Perbaikan data kontak',
     'Nomor telepon saya berubah, bagaimana cara memperbaruinya?', 'diterima', null],
];

$st = $db->prepare('INSERT IGNORE INTO laporan
    (nomor_laporan, id_pengguna, kategori, judul, isi, status, catatan_admin)
    VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ($contoh as $l) {
    $st->execute($l);
}

echo '[OK] ', $st->rowCount() ? 'laporan baru ditambahkan' : 'laporan sudah ada', ".\n";
