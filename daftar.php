<?php
require_once __DIR__ . '/includes/sesi.php';

$pesan = '';
$isi = ['nama' => '', 'nik' => '', 'email' => '', 'hp' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach ($isi as $k => $_) {
        $isi[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');

    // validasi di server (aturan sama dengan atribut HTML, A-01)
    if (!batas_percobaan(ip_klien(), 'daftar', 10, 3600)) {
        http_response_code(429);
        $pesan = 'Terlalu banyak percobaan daftar. Coba lagi dalam 1 jam.';
    } elseif ($isi['nama'] === '' || $isi['alamat'] === '') {
        $pesan = 'Nama dan alamat wajib diisi.';
    } elseif (!preg_match('/^\d{16}$/', $isi['nik'])) {
        $pesan = 'NIK harus 16 angka.';
    } elseif (!preg_match('/^08\d{8,11}$/', $isi['hp'])) {
        $pesan = 'Nomor HP diawali 08, total 10 sampai 13 angka.';
    } elseif ($isi['email'] !== '' && !filter_var($isi['email'], FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email belum benar.';
    } elseif (strlen($password) < 8 || strlen($password) > 72 || $password !== (string) ($_POST['konfirmasi'] ?? '')) {
        $pesan = 'Password minimal 8 karakter (maksimal 72 byte) dan harus sama dengan konfirmasinya.';
    } else {
        try {
            db()->prepare('INSERT INTO pengguna (nik, nama_lengkap, email, no_hp, alamat, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$isi['nik'], $isi['nama'], $isi['email'] ?: null, $isi['hp'], $isi['alamat'], password_hash($password, PASSWORD_DEFAULT)]);
            header('Location: masuk.php?daftar=ok');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $pesan = 'NIK ini sudah terdaftar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | SORA</title>
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css?v=10">
</head>
<body class="halaman-auth">
<main class="auth-kartu daftar">
    <a href="index.php" class="auth-kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>Beranda</a>
    <section class="auth-sambutan">
        <div class="sambutan-teks">
            <h1>SELAMAT DATANG</h1>
            <strong>Smart One-Stop Regional Access</strong>
            <p>Buat satu akun untuk mengurus tagihan, berkas, dan laporan daerah. Ini prototipe, jadi gunakan data contoh.</p>
        </div>
    </section>

    <section class="auth-isian">
        <a href="index.php" class="auth-logo"><img src="assets/img/logo.png" alt="SORA, kembali ke beranda"></a>
        <h2>Daftar</h2>

        <form method="post" class="auth-form">
            <?= input_csrf() ?>
            <div class="baris">
                <div class="kolom">
                    <label for="nama">Nama Lengkap Sesuai KTP</label>
                    <div class="masukan">
                        <?= ikon('orang') ?>
                        <input id="nama" name="nama" value="<?= e($isi['nama']) ?>" type="text" placeholder="Nama lengkap" autocomplete="name" required>
                    </div>
                </div>
            </div>

            <div class="baris">
                <div class="kolom">
                    <label for="nik">Username</label>
                    <div class="masukan">
                        <?= ikon('kartu') ?>
                        <input id="nik" name="nik" value="<?= e($isi['nik']) ?>" type="text" placeholder="Diisi dengan NIK fiktif" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" title="NIK berisi 16 angka" autocomplete="username" required>
                    </div>
                </div>
            </div>

            <div class="baris">
                <div class="kolom">
                    <label for="email">Alamat Email (opsional)</label>
                    <div class="masukan">
                        <?= ikon('surel') ?>
                        <input id="email" name="email" value="<?= e($isi['email']) ?>" type="email" placeholder="Masukkan email" autocomplete="email">
                    </div>
                </div>
                <div class="kolom">
                    <label for="hp">Nomor HP</label>
                    <div class="masukan">
                        <?= ikon('telepon') ?>
                        <input id="hp" name="hp" value="<?= e($isi['hp']) ?>" type="tel" placeholder="08xxxxxxxxxx" inputmode="numeric" pattern="08[0-9]{8,11}" title="Diawali 08, total 10 sampai 13 angka" autocomplete="tel" required>
                    </div>
                </div>
            </div>

            <div class="baris">
                <div class="kolom">
                    <label for="alamat">Alamat</label>
                    <div class="masukan">
                        <?= ikon('rumah') ?>
                        <input id="alamat" name="alamat" value="<?= e($isi['alamat']) ?>" type="text" placeholder="Masukkan alamat" autocomplete="street-address" required>
                    </div>
                </div>
            </div>

            <div class="baris">
                <div class="kolom">
                    <label for="password">Password</label>
                    <div class="masukan">
                        <?= ikon('gembok') ?>
                        <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="lihat" aria-pressed="false">LIHAT</button>
                    </div>
                </div>
                <div class="kolom">
                    <label for="konfirmasi">Konfirmasi Password</label>
                    <div class="masukan">
                        <?= ikon('gembok') ?>
                        <input id="konfirmasi" name="konfirmasi" type="password" placeholder="Ulangi password" autocomplete="new-password" required>
                        <button type="button" class="lihat" aria-pressed="false">LIHAT</button>
                    </div>
                </div>
            </div>

            <button type="submit" class="auth-tombol">Daftar</button>
            <p class="pesan" role="status"><?= e($pesan) ?></p>
        </form>

        <p class="pindah">Sudah memiliki akun? <a href="masuk.php">Masuk di sini</a></p>
    </section>
</main>
<script src="assets/js/auth.js"></script>
</body>
</html>