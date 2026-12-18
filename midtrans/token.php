<?php
// Dipanggil lewat fetch dari tombol "Bayar sekarang" di halaman modul.
// Membuat transaksi Snap dan mengembalikan token, tanpa berpindah halaman.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/bayar.php';

header('Content-Type: application/json; charset=utf-8');
$saya = wajib_login();
$db = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);
    exit;
}
cek_csrf();

$nomor = (string) ($_POST['t'] ?? '');
try {
    $hasil = bayar_midtrans($db, $nomor, $saya['id']);
} catch (Throwable $ex) {
    error_log('Gagal membuat token Snap: ' . $ex->getMessage());
    http_response_code(502);
    echo json_encode(['ok' => false, 'pesan' => 'Gagal menghubungi Midtrans. Coba lagi.']);
    exit;
}

if (!$hasil) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'pesan' => 'Tagihan tidak dapat dibayar (sudah lunas atau dibatalkan).']);
    exit;
}

$_SESSION['snap_' . $hasil['kode']] = $hasil['token'];
if (!empty($hasil['redirect_url'])) {
    $_SESSION['snap_url_' . $hasil['kode']] = $hasil['redirect_url'];
}

echo json_encode([
    'ok'           => true,
    'kode'         => $hasil['kode'],
    'token'        => $hasil['token'],
    'redirect_url' => $hasil['redirect_url'],
]);
