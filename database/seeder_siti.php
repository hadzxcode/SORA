<?php
// Akun dummy Siti Aminah + menautkan 3 tagihan miliknya. Jalankan SETELAH seeder lain. Aman diulang.
require_once __DIR__ . '/../config/koneksi.php';

if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Seeder hanya dapat dijalankan dari localhost.');
}
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$db = db();
$nik = '3319036005980003';
$db->prepare('INSERT IGNORE INTO pengguna (nik, nama_lengkap, no_hp, alamat, password_hash) VALUES (?, ?, ?, ?, ?)')
   ->execute([$nik, 'Siti Aminah', '081234567803', 'Jl. Kenanga No. 5, Kudus (data simulasi)', password_hash('siti12345', PASSWORD_DEFAULT)]);

$st = $db->prepare("UPDATE tagihan SET id_pengguna = (SELECT id_pengguna FROM pengguna WHERE nik = ?)
                    WHERE nomor_tagihan IN ('SORA-TGH-000002', 'SORA-TGH-000004', 'SORA-TGH-000006')");
$st->execute([$nik]);
echo "[OK] Akun Siti: NIK $nik | password siti12345. Tagihan ditautkan: " . $st->rowCount() . "\n";