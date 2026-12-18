<?php
// Salin file ini menjadi config/koneksi.php lalu isi sesuai environment lokal.
// Jangan commit config/koneksi.php (berisi kredensial).

const DB_HOST_BAWAAN = '127.0.0.1';
const DB_PORT_BAWAAN = '3306';
const DB_NAMA_BAWAAN = 'db_sora';
const DB_USER_BAWAAN = 'root';
const DB_PASS_BAWAAN = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('SORA_DB_HOST') ?: DB_HOST_BAWAAN;
    $port = getenv('SORA_DB_PORT') ?: DB_PORT_BAWAAN;
    $nama = getenv('SORA_DB_NAMA') ?: DB_NAMA_BAWAAN;
    $user = getenv('SORA_DB_USER') ?: DB_USER_BAWAAN;
    $pass = getenv('SORA_DB_PASS') !== false ? getenv('SORA_DB_PASS') : DB_PASS_BAWAAN;

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$nama};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $ex) {
        error_log('Koneksi db_sora gagal: ' . $ex->getMessage());
        http_response_code(500);
        exit('Tidak dapat terhubung ke database. Pastikan MySQL berjalan dan db_sora sudah dibuat.');
    }

    return $pdo;
}
