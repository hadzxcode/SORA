<?php
// Migrasi aman dijalankan ulang: memastikan ENUM metode_bayar memiliki nilai
// 'credit_card' dan 'midtrans' (selain empat nilai bawaan).
require_once __DIR__ . '/../config/koneksi.php';

$db = db();
$kolom = $db->query("SHOW COLUMNS FROM pembayaran LIKE 'metode_bayar'")->fetch();
$definisi = (string) ($kolom['Type'] ?? '');
$nilai = ['virtual_account', 'qris', 'transfer_bank', 'ewallet', 'credit_card', 'midtrans'];

if (strpos($definisi, 'credit_card') !== false && strpos($definisi, "'midtrans'") !== false) {
    echo "Kolom metode_bayar sudah sesuai. Tidak ada yang diubah.\n";
    exit;
}

$daftar = implode(",", array_map(fn($v) => "'{$v}'", $nilai));
$db->exec("ALTER TABLE pembayaran MODIFY metode_bayar ENUM({$daftar}) NOT NULL");
echo "Migrasi berhasil: metode_bayar = ENUM({$daftar})\n";
