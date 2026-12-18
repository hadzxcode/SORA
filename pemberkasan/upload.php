<?php
// Endpoint AJAX unggah file sementara.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/berkas.php';

header('Content-Type: application/json; charset=utf-8');
$saya = wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);
    exit;
}
cek_csrf();

$slot = (string) ($_POST['slot'] ?? '');
$ctx  = (string) ($_POST['ctx'] ?? 'sktm');
$no   = (string) ($_POST['no'] ?? '');

if (!in_array($slot, ['ktp', 'kk', 'bukti_usaha'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'pesan' => 'Jenis dokumen tidak dikenal.']);
    exit;
}
if (!in_array($ctx, ['sktm', 'domisili', 'nikah', 'kematian', 'umkm', 'revisi'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'pesan' => 'Konteks unggahan tidak dikenal.']);
    exit;
}
if ($ctx === 'revisi') {
    $st = db()->prepare('SELECT id_pengajuan, status FROM pengajuan_berkas WHERE nomor_pengajuan = ? AND id_pengguna = ?');
    $st->execute([$no, $saya['id']]);
    $row = $st->fetch();
    if (!$row || $row['status'] !== 'revisi') {
        http_response_code(409);
        echo json_encode(['ok' => false, 'pesan' => 'Pengajuan ini tidak sedang direvisi.']);
        exit;
    }
}

$file = $_FILES['file'] ?? null;
if (!$file) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'pesan' => 'Tidak ada berkas dikirim.']);
    exit;
}

try {
    $meta = simpan_upload_berkas($file, $slot);
} catch (Throwable $ex) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'pesan' => $ex->getMessage()]);
    exit;
}

if ($ctx === 'revisi') {
    $_SESSION['berkas_revisi'][$no][$slot] = $meta;
} else {
    $_SESSION[$ctx . '_upload'][$slot] = $meta;
}

echo json_encode([
    'ok'     => true,
    'slot'   => $slot,
    'token'  => $meta['token'],
    'nama'   => $meta['nama_asli'],
    'ukuran' => format_ukuran_file($meta['ukuran']),
]);