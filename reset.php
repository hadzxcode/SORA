<?php
require_once __DIR__ . '/includes/sesi.php';

// Yang sudah login mengganti password lewat halaman Pengaturan
if (pengguna()) {
    header('Location: index.php');
    exit;
}

$pesan = '';
$isi = ['nik' => '', 'nama' => '', 'hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach ($isi as $k => $_) {
        $isi[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');

    // shortcut: verifikasi data diri (NIK + nama + HP) hanya cukup untuk prototipe, ganti dengan OTP email/WhatsApp sebelum dipakai warga asli
    if (!batas_percobaan(ip_klien(), 'reset', 5, 900) || !batas_percobaan('akun', 'reset:' . $isi['nik'], 10, 3600)) {
        http_response_code(429);
        $pesan = 'Terlalu banyak percobaan. Coba lagi nanti.';
    } elseif (strlen($password) < 8 || strlen($password) > 72 || $password !== (string) ($_POST['konfirmasi'] ?? '')) {
        $pesan = 'Password minimal 8 karakter (maksimal 72 byte) dan harus sama dengan konfirmasinya.';
    } else {
        // Akun admin sengaja tidak bisa direset dari sini
        $st = db()->prepare("SELECT id_pengguna FROM pengguna
                             WHERE nik = ? AND nama_lengkap = ? AND no_hp = ? AND role = 'masyarakat' AND status_akun = 'aktif'");
        $st->execute([$isi['nik'], $isi['nama'], $isi['hp']]);
        $id = $st->fetchColumn();
        if ($id) {
            db()->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            header('Location: masuk.php?reset=ok');
            exit;
        }
        $pesan = 'Data tidak cocok, atau akun tidak bisa direset dari sini.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | SORA</title>
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css?v=10">
</head>
<body class="halaman-auth">
<main class="auth-kartu">
    <a href="masuk.php" class="auth-kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>Masuk</a>
    <section class="auth-sambutan">
        <div class="sambutan-teks">
            <h1>LUPA PASSWORD?</h1>
            <strong>Smart One-Stop Regional Access</strong>
            <p>Cocokkan data akun Anda, lalu buat password baru.</p>
        </div>
    </section>

    <section class="auth-isian">
        <a href="index.php" class="auth-logo"><img src="assets/img/logo.png" alt="SORA, kembali ke beranda"></a>
        <h2>Reset Password</h2>

        <form method="post" class="auth-form">
            <?= input_csrf() ?>
<?php foreach ([
    ['nik', 'Username (NIK)', 'kartu', 'Masukkan NIK', 'inputmode="numeric" maxlength="16" pattern="[0-9]{16}" title="NIK berisi 16 angka" autocomplete="username"'],
    ['nama', 'Nama Lengkap Sesuai KTP', 'orang', 'Nama lengkap', 'maxlength="100" autocomplete="name"'],
    ['hp', 'Nomor HP Terdaftar', 'telepon', '08xxxxxxxxxx', 'inputmode="numeric" maxlength="15" autocomplete="tel"'],
] as [$id, $label, $gbr, $contoh, $atribut]): ?>
            <div class="kolom">
                <label for="<?= $id ?>"><?= $label ?></label>
                <div class="masukan">
                    <?= ikon($gbr) ?>
                    <input type="text" id="<?= $id ?>" name="<?= $id ?>" value="<?= e($isi[$id]) ?>" placeholder="<?= $contoh ?>" <?= $atribut ?> required>
                </div>
            </div>
<?php endforeach; ?>
<?php foreach ([['password', 'Password Baru', 'Minimal 8 karakter'], ['konfirmasi', 'Konfirmasi Password Baru', 'Ulangi password']] as [$id, $label, $contoh]): ?>
            <div class="kolom">
                <label for="<?= $id ?>"><?= $label ?></label>
                <div class="masukan">
                    <?= ikon('gembok') ?>
                    <input type="password" id="<?= $id ?>" name="<?= $id ?>" placeholder="<?= $contoh ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <button type="button" class="lihat" aria-pressed="false">LIHAT</button>
                </div>
            </div>
<?php endforeach; ?>
            <button type="submit" class="auth-tombol">Simpan Password Baru</button>
            <p class="pesan" role="status"><?= e($pesan) ?></p>
        </form>

        <p class="pindah">Ingat password Anda? <a href="masuk.php">Masuk di sini</a></p>
    </section>
</main>
<script src="assets/js/auth.js"></script>
</body>
</html>