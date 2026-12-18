<?php
// Webhook Midtrans. Midtrans mengirim POST berisi JSON jika pembayaran berubah status.
// Daftarkan URL ini di dashboard Midtrans: <alamat aplikasi>/midtrans/notification.php
// atau otomatis dikirim lewat payload "notifications" saat Snap transaction dibuat.
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/bayar.php';

$maksPayload = 1024 * 1024;
$mentah = file_get_contents('php://input', false, null, 0, $maksPayload + 1);
if ($mentah === false || strlen($mentah) > $maksPayload) {
    http_response_code(413);
    exit('Payload notifikasi terlalu besar.');
}
$n = json_decode($mentah, true);
if (!is_array($n)) {
    $n = $_POST;
}
if (!is_array($n) || empty($n['order_id'])) {
    http_response_code(400);
    exit('Notifikasi tidak valid.');
}
$orderLog = preg_replace('/[^A-Za-z0-9._-]/', '?', substr((string) $n['order_id'], 0, 80));

// Signature key = sha512(order_id + status_code + gross_amount + server key).
if (!midtrans_signature_valid($n)) {
    error_log('Midtrans: signature tidak valid untuk ' . $orderLog);
    http_response_code(401);
    exit('Signature tidak valid.');
}

$db = db();
try {
    // Signature Midtrans tidak mencakup transaction_status, jadi isi notifikasi tidak dipercaya:
    // status yang dipakai diambil langsung dari Status API.
    $n = midtrans_status((string) $n['order_id']);
    if (empty($n['transaction_status'])) {
        throw new RuntimeException('Status transaksi belum tersedia.');
    }
    $proses = midtrans_proses($db, $n);
} catch (Throwable $ex) {
    error_log('Midtrans webhook gagal (' . $orderLog . '): ' . $ex->getMessage());
    http_response_code(500);
    exit('Gagal memproses notifikasi.');
}

if (!$proses['ok']) {
    error_log('Midtrans webhook: ' . $n['order_id'] . ' -> ' . $proses['pesan']);
}

// Balas 200 agar Midtrans berhenti mengirim ulang notifikasi.
http_response_code(200);
echo 'OK';