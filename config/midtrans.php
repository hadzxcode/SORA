<?php
// Kredensial dibaca dari environment atau file lokal yang tidak ikut diekspor.
// Atur SORA_MIDTRANS_SERVER_KEY, SORA_MIDTRANS_CLIENT_KEY, dan SORA_MIDTRANS_SIGNATURE_KEY saat deployment.

const MIDTRANS_SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v1/transactions';
const MIDTRANS_API_URL  = 'https://api.sandbox.midtrans.com/v2';
// File opsional lokal untuk XAMPP. Jangan masukkan file ini ke folder berbagi.
$berkasKredensialLokal = __DIR__ . '/midtrans.local.php';
if (is_file($berkasKredensialLokal)) {
    require_once $berkasKredensialLokal;
}
if (!defined('MIDTRANS_SERVER_KEY')) {
    define('MIDTRANS_SERVER_KEY', (string) (getenv('SORA_MIDTRANS_SERVER_KEY') ?: ''));
}
if (!defined('MIDTRANS_CLIENT_KEY')) {
    define('MIDTRANS_CLIENT_KEY', (string) (getenv('SORA_MIDTRANS_CLIENT_KEY') ?: ''));
}
if (!defined('MIDTRANS_SIGNATURE_KEY')) {
    define('MIDTRANS_SIGNATURE_KEY', (string) (getenv('SORA_MIDTRANS_SIGNATURE_KEY') ?: ''));
}

// Alamat akar aplikasi (http://localhost/sora/) dihitung dari letak folder config/,
// bukan dari SCRIPT_NAME, supaya sama baik dipanggil dari halaman root maupun subfolder.
function sora_base_url(): string
{
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $akar  = realpath(__DIR__ . '/..');
    $dokumen = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

    if ($akar && $dokumen && strpos($akar, $dokumen) === 0) {
        $bagian = trim(str_replace('\\', '/', substr($akar, strlen($dokumen))), '/');
        return $skema . '://' . $host . '/' . ($bagian !== '' ? $bagian . '/' : '');
    }

    $direktori = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $direktori = rtrim($direktori, '/');
    return $skema . '://' . $host . ($direktori === '.' || $direktori === '/' ? '/' : $direktori . '/');
}

function midtrans_server_key(): string
{
    return getenv('SORA_MIDTRANS_SERVER_KEY') ?: MIDTRANS_SERVER_KEY;
}

function midtrans_client_key(): string
{
    return getenv('SORA_MIDTRANS_CLIENT_KEY') ?: MIDTRANS_CLIENT_KEY;
}

function midtrans_signature_key(): string
{
    return getenv('SORA_MIDTRANS_SIGNATURE_KEY') ?: MIDTRANS_SIGNATURE_KEY;
}

function midtrans_notification_url(): string
{
    return getenv('SORA_MIDTRANS_NOTIFICATION_URL') ?: (rtrim(sora_base_url(), '/') . '/midtrans/notification.php');
}

// Tidak ada enabled_payments: semua metode Midtrans tampil di popup Snap
// dan dipilih sendiri oleh pengguna.

// Permintaan HTTP dengan Basic Auth (server key sebagai username, sandi kosong).
function midtrans_request(string $url, ?string $json = null): ?array
{
    $serverKey = midtrans_server_key();
    if ($serverKey === '') {
        throw new RuntimeException('Kredensial Midtrans belum dikonfigurasi.');
    }

    $Headers = [
        'Accept: application/json',
        'Content-Type: application/json',
    ];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opsi = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERPWD        => $serverKey . ':',
            CURLOPT_HTTPHEADER     => $Headers,
        ];
        if ($json !== null) {
            $opsi[CURLOPT_POST]       = true;
            $opsi[CURLOPT_POSTFIELDS] = $json;
        }
        curl_setopt_array($ch, $opsi);
        $mentah = curl_exec($ch);
        $kode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $galat  = curl_error($ch);
        curl_close($ch);

        if ($mentah === false) {
            throw new RuntimeException('Midtrans tidak dapat dihubungi: ' . $galat);
        }
        if ($kode < 200 || $kode >= 300) {
            throw new RuntimeException('Midtrans menolak permintaan (HTTP ' . $kode . '): ' . midtrans_pesan_galat($mentah));
        }
        return json_decode($mentah, true);
    }

    // Cadangan bila ekstensi curl tidak aktif.
    $konteks = stream_context_create([
        'http' => [
            'method'        => $json === null ? 'GET' : 'POST',
            'header'        => implode("\r\n", $Headers) . "\r\nAuthorization: Basic " . base64_encode($serverKey . ':'),
            'content'       => $json ?? '',
            'timeout'       => 30,
            'ignore_errors' => true,
        ],
    ]);
    $mentah = @file_get_contents($url, false, $konteks);
    if ($mentah === false) {
        throw new RuntimeException('Midtrans tidak dapat dihubungi.');
    }
    return json_decode($mentah, true);
}

function midtrans_pesan_galat(string $mentah): string
{
    $data = json_decode($mentah, true);
    if (is_array($data)) {
        return (string) ($data['error_messages'][0] ?? $data['message'] ?? 'permintaan ditolak');
    }
    return 'permintaan ditolak';
}

// Buat transaksi Snap. Mengembalikan ['token' => ..., 'redirect_url' => ...].
function midtrans_snap_token(array $payload): array
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $hasil = midtrans_request(MIDTRANS_SNAP_URL, $json);
    if (!is_array($hasil) || empty($hasil['token'])) {
        $keterangan = '';
        if (is_array($hasil)) {
            $keterangan = implode(', ', array_map('strval', array_slice((array) ($hasil['error_messages'] ?? []), 0, 2)))
                ?: (string) ($hasil['message'] ?? print_r($hasil, true));
        }
        throw new RuntimeException('Midtrans tidak mengembalikan Snap token: ' . $keterangan);
    }
    return $hasil;
}

// Ambil status transaksi langsung dari Midtrans (dipakai tombol "Cek status").
function midtrans_status(string $orderId): ?array
{
    return midtrans_request(MIDTRANS_API_URL . '/' . rawurlencode($orderId) . '/status');
}

// Verifikasi signature_key dari notifikasi/status Midtrans.
// Akun sandbox ini menandatangani memakai MIDTRANS_SIGNATURE_KEY. Kunci request
// juga diterima sebagai cadangan bila suatu saat keduanya disamakan Midtrans.
function midtrans_signature_valid(array $n): bool
{
    $diterima = (string) ($n['signature_key'] ?? '');
    if ($diterima === '') {
        return false;
    }
    $dasar = (string) ($n['order_id'] ?? '')
        . (string) ($n['status_code'] ?? '')
        . (string) ($n['gross_amount'] ?? '');
    $kunciTersedia = array_unique(array_filter(
        [midtrans_signature_key(), midtrans_server_key()],
        static fn(string $kunci): bool => $kunci !== ''
    ));
    foreach ($kunciTersedia as $kunci) {
        if (hash_equals(hash('sha512', $dasar . $kunci), $diterima)) {
            return true;
        }
    }
    return false;
}

// Terjemahkan status Midtrans ke status penyimpanan SORA.
function midtrans_petakan_status(string $transactionStatus, string $fraudStatus = ''): array
{
    return match ($transactionStatus) {
        'settlement', 'capture' => $fraudStatus === 'challenge'
            ? ['pending', 'menunggu', false]
            : ['berhasil', 'lunas', true],
        'pending'              => ['pending', 'menunggu', false],
        'expire'               => ['kedaluwarsa', 'belum_bayar', false],
        'cancel'               => ['dibatalkan', 'belum_bayar', false],
        'deny'                 => ['gagal', 'belum_bayar', false],
        default                => ['pending', 'menunggu', false],
    };
}
