<?php
// Anti brute force dan pembacaan IP asli di belakang Cloudflare.

function ip_dalam_rentang(string $ip, string $cidr): bool
{
    [$net, $bit] = explode('/', $cidr);
    $a = @inet_pton($ip);
    $b = inet_pton($net);
    if ($a === false || strlen($a) !== strlen($b)) {
        return false;
    }
    $penuh = intdiv((int) $bit, 8);
    $sisa = (int) $bit % 8;
    if (strncmp($a, $b, $penuh) !== 0) {
        return false;
    }
    return $sisa === 0 || (ord($a[$penuh]) >> (8 - $sisa)) === (ord($b[$penuh]) >> (8 - $sisa));
}

// Header dari Cloudflare hanya dipercaya bila koneksi datang dari Cloudflare
// atau dari jaringan lokal/loopback (Cloudflare Tunnel). Selain itu bisa dipalsukan.
function lewat_proxy_tepercaya(): bool
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return true;
    }
    // Sumber: https://www.cloudflare.com/ips/
    foreach ([
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ] as $cidr) {
        if (ip_dalam_rentang($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

function ip_klien(): string
{
    $asli = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if (lewat_proxy_tepercaya() && filter_var($asli, FILTER_VALIDATE_IP)) {
        return $asli;
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

// Catat satu percobaan; false bila sudah melewati $maks dalam $detik.
function batas_percobaan(string $sumber, string $kunci, int $maks, int $detik): bool
{
    $id = [hash('sha256', $sumber), hash('sha256', $kunci)];
    db()->prepare("INSERT INTO login_rate_limits (ip_hash, identity_hash, window_started, attempts)
                   VALUES (?, ?, NOW(), 1)
                   ON DUPLICATE KEY UPDATE
                       attempts = IF(window_started < DATE_SUB(NOW(), INTERVAL $detik SECOND), 1, LEAST(attempts + 1, 60000)),
                       window_started = IF(window_started < DATE_SUB(NOW(), INTERVAL $detik SECOND), NOW(), window_started)")
        ->execute($id);
    $st = db()->prepare('SELECT attempts FROM login_rate_limits WHERE ip_hash = ? AND identity_hash = ?');
    $st->execute($id);
    return (int) $st->fetchColumn() <= $maks;
}