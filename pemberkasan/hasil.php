<?php
// Unduh/lihat dokumen hasil Pemberkasan yang sudah diterbitkan admin.
// Hanya pemilik pengajuan atau admin yang boleh mengakses.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/berkas.php';

$saya = wajib_login(['masyarakat', 'admin']);
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT id_pengajuan, id_pengguna, nomor_pengajuan, status, file_hasil_path
                     FROM pengajuan_berkas WHERE id_pengajuan = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p || ((int) $p['id_pengguna'] !== (int) $saya['id'] && ($saya['role'] ?? '') !== 'admin')) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}
if ($p['status'] !== 'disetujui' || empty($p['file_hasil_path'])) {
    http_response_code(404);
    exit('Dokumen belum diterbitkan.');
}

$file = dirname(__DIR__) . '/' . ltrim($p['file_hasil_path'], '/');
if (!is_file($file)) {
    http_response_code(404);
    exit('Berkas tidak ada di disk.');
}

$namaUnduh = 'Surat-' . preg_replace('/[^A-Za-z0-9-]/', '-', $p['nomor_pengajuan']) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="' . $namaUnduh . '"');
header('X-Content-Type-Options: nosniff');
readfile($file);
