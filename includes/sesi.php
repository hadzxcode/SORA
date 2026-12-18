<?php
// Sesi login, hak akses per peran, dan perlindungan CSRF. Dipakai semua halaman yang butuh login.
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/batas.php';

// HTTPS berakhir di Cloudflare: beri tahu PHP agar cookie dan tautan tetap aman.
if (lewat_proxy_tepercaya() && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']),
        'use_strict_mode' => true,
    ]);
}

// Pengguna yang sedang login: ['id', 'nik', 'nama', 'role'] atau null
function pengguna(): ?array
{
    return $_SESSION['pengguna'] ?? null;
}

// Tolak tamu (arahkan ke login) dan peran yang salah (403).
// $role boleh satu peran (string) atau beberapa peran (array).
function wajib_login(string|array $role = 'masyarakat'): array
{
    $p = pengguna();
    if (!$p) {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $tujuan = basename($_SERVER['SCRIPT_NAME']) . ($query !== '' ? '?' . $query : '');
        header('Location: masuk.php?next=' . urlencode($tujuan));
        exit;
    }
    $diizinkan = is_array($role) ? $role : [$role];
    if (!in_array($p['role'], $diizinkan, true)) {
        http_response_code(403);
        exit('Halaman ini tidak tersedia untuk peran Anda.');
    }
    return $p;
}

function input_csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function cek_csrf(): void
{
    $token = (string) ($_SESSION['csrf'] ?? '');
    if ($token === '' || !hash_equals($token, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}