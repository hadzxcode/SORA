<?php
// Unduh lampiran; hanya pemilik atau admin.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/berkas.php';

$saya = pengguna();
if (!$saya) {
    header('Location: ../masuk.php');
    exit;
}
$idLampiran = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT l.*, p.id_pengguna
                     FROM pengajuan_lampiran l
                     JOIN pengajuan_berkas p ON p.id_pengajuan = l.id_pengajuan
                     WHERE l.id_lampiran = ?');
$st->execute([$idLampiran]);
$l = $st->fetch();
if (!$l || ((int) $l['id_pengguna'] !== (int) $saya['id'] && ($saya['role'] ?? '') !== 'admin')) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}
$path = dirname(__DIR__) . '/' . $l['path'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak ada di disk.');
}

header('Content-Type: ' . ($l['tipe_file'] ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . rawurlencode($l['nama_file']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);