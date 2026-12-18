<?php
// Sinkronkan transaksi yang masih pending di database dengan status nyata di Midtrans.
// Berguna bila webhook tidak menjangkau localhost sehingga status tidak ter-update.
// Aman dijalankan berulang: hanya transaksi pending yang ditanyakan.
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/bayar.php';

if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Script hanya dapat dijalankan dari localhost.');
}
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$db = db();
$daftar = $db->query("SELECT kode_transaksi FROM pembayaran WHERE status = 'pending' ORDER BY id_pembayaran")->fetchAll();
if (!$daftar) {
    echo "Tidak ada transaksi pending.\n";
    exit;
}

$berubah = 0;
foreach ($daftar as $r) {
    $kode = (string) $r['kode_transaksi'];
    try {
        $hasil = midtrans_status($kode);
    } catch (Throwable $ex) {
        echo "[GAGAL] $kode: " . $ex->getMessage() . "\n";
        continue;
    }
    if (!is_array($hasil) || (string) ($hasil['status_code'] ?? '') === '404') {
        echo "[LEWAT] $kode: belum ditemukan di Midtrans.\n";
        continue;
    }
    if (empty($hasil['transaction_status'])) {
        echo "[LEWAT] $kode: jawaban status tidak dikenali.\n";
        continue;
    }
    if (!midtrans_signature_valid($hasil)) {
        echo "[GAGAL] $kode: signature tidak valid.\n";
        continue;
    }
    $proses = midtrans_proses($db, $hasil);
    echo "[$kode] " . ($hasil['transaction_status'] ?? '-')
       . " -> " . ($proses['pembayaran'] ?? '-')
       . " / tagihan " . ($proses['tagihan'] ?? '-') . "\n";
    if (!empty($proses['ok']) && $proses['pembayaran'] !== 'pending') {
        $berubah++;
    }
}

echo "Selesai. $berubah transaksi berubah status.\n";
