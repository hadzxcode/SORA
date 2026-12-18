<?php
// Cek status transaksi langsung ke Midtrans. Dipakai tombol "Cek status" di checkout.php
// dan sebagai cadangan ketika webhook belum bisa menjangkau localhost.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/bayar.php';

header('Content-Type: application/json; charset=utf-8');
$saya = wajib_login();
$db = db();
$kode = (string) ($_GET['k'] ?? '');

$st = $db->prepare('SELECT status FROM pembayaran WHERE kode_transaksi = ? AND id_pengguna = ?');
$st->execute([$kode, $saya['id']]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'pesan' => 'Transaksi tidak ditemukan.']);
    exit;
}

// Status akhir tidak perlu ditanyakan lagi ke Midtrans.
if (in_array($p['status'], ['berhasil', 'gagal', 'kedaluwarsa', 'dibatalkan'], true)) {
    echo json_encode(['ok' => true, 'pembayaran' => $p['status'], 'sumber' => 'database']);
    exit;
}

try {
    $hasil = midtrans_status($kode);
} catch (Throwable $ex) {
    error_log('Cek status Midtrans gagal (' . $kode . '): ' . $ex->getMessage());
    http_response_code(502);
    echo json_encode(['ok' => false, 'pesan' => 'Gagal menghubungi Midtrans.']);
    exit;
}

// Transaksi Snap yang belum diselesaikan kadang belum muncul di Status API (404).
if (is_array($hasil) && (string) ($hasil['status_code'] ?? '') === '404') {
    echo json_encode(['ok' => true, 'pembayaran' => 'pending', 'sumber' => 'midtrans',
                      'pesan' => 'Transaksi belum ditemukan di Midtrans.']);
    exit;
}

if (!is_array($hasil) || empty($hasil['transaction_status'])) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'pesan' => 'Jawaban status Midtrans tidak dikenali.']);
    exit;
}

// Status API juga mengirim signature_key; verifikasi bila tersedia.
if (!empty($hasil['signature_key']) && !midtrans_signature_valid($hasil)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'pesan' => 'Tanda tangan status tidak valid.']);
    exit;
}

try {
    $proses = midtrans_proses($db, $hasil);
} catch (Throwable $ex) {
    error_log('Proses status Midtrans gagal (' . $kode . '): ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'pesan' => 'Gagal menyimpan status pembayaran.']);
    exit;
}

echo json_encode($proses + ['sumber' => 'midtrans']);
