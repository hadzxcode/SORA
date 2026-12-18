<?php
// Pengaturan profil: ubah data akun dan/atau ganti password.
require_once __DIR__ . '/includes/sesi.php';

$saya = wajib_login(['masyarakat', 'admin']);
$db = db();

$st = $db->prepare('SELECT id_pengguna, nik, nama_lengkap, email, no_hp, alamat, role, status_akun
                    FROM pengguna WHERE id_pengguna = ?');
$st->execute([$saya['id']]);
$u = $st->fetch();
if (!$u) {
    http_response_code(404);
    exit('Akun tidak ditemukan.');
}

$isi = [
    'nama'    => (string) $u['nama_lengkap'],
    'email'   => (string) ($u['email'] ?? ''),
    'hp'      => (string) $u['no_hp'],
    'alamat'  => (string) $u['alamat'],
];
$galat = '';
$berhasil = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach ($isi as $k => $_) {
        $isi[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $lama = (string) ($_POST['password_lama'] ?? '');
    $baru = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi = (string) ($_POST['konfirmasi'] ?? '');
    $gantiPassword = ($lama !== '' || $baru !== '' || $konfirmasi !== '');

    if ($isi['nama'] === '' || $isi['alamat'] === '') {
        $galat = 'Nama lengkap dan alamat wajib diisi.';
    } elseif (!preg_match('/^08\d{8,11}$/', $isi['hp'])) {
        $galat = 'Nomor HP diawali 08, total 10 sampai 13 angka.';
    } elseif ($isi['email'] !== '' && !filter_var($isi['email'], FILTER_VALIDATE_EMAIL)) {
        $galat = 'Format email belum benar.';
    } elseif ($gantiPassword) {
        $stCek = $db->prepare('SELECT password_hash FROM pengguna WHERE id_pengguna = ?');
        $stCek->execute([$saya['id']]);
        $hash = (string) $stCek->fetchColumn();
        if ($lama === '' || $baru === '' || $konfirmasi === '') {
            $galat = 'Lengkapi password lama, password baru, dan konfirmasinya.';
        } elseif (!batas_percobaan('akun:' . $saya['id'], 'ganti-password', 5, 900)) {
            $galat = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
        } elseif (!password_verify($lama, $hash)) {
            $galat = 'Password lama tidak sesuai.';
        } elseif (strlen($baru) < 8 || strlen($baru) > 72) {
            $galat = 'Password baru minimal 8 karakter dan maksimal 72 byte.';
        } elseif ($baru !== $konfirmasi) {
            $galat = 'Password baru dan konfirmasi tidak sama.';
        }
    }

    if (!$galat) {
        try {
            if ($gantiPassword) {
                $db->prepare('UPDATE pengguna SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, password_hash = ?
                              WHERE id_pengguna = ?')
                   ->execute([$isi['nama'], $isi['email'] ?: null, $isi['hp'], $isi['alamat'],
                              password_hash($baru, PASSWORD_DEFAULT), $saya['id']]);
            } else {
                $db->prepare('UPDATE pengguna SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?
                              WHERE id_pengguna = ?')
                   ->execute([$isi['nama'], $isi['email'] ?: null, $isi['hp'], $isi['alamat'], $saya['id']]);
            }
            $_SESSION['pengguna']['nama'] = $isi['nama'];
            header('Location: pengaturan.php?ok=' . ($gantiPassword ? '2' : '1'));
            exit;
        } catch (PDOException $ex) {
            error_log('Gagal menyimpan profil: ' . $ex->getMessage());
            $galat = 'Profil gagal disimpan. Coba lagi.';
        }
    }
}

if (!empty($_GET['ok'])) {
    $berhasil = $_GET['ok'] === '2'
        ? 'Data profil dan password berhasil diperbarui.'
        : 'Data profil berhasil diperbarui.';
}

$judul = 'Pengaturan Profil | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/admin.css'];
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <span>Pengaturan Profil</span>
        </nav>

        <h1>Pengaturan Profil</h1>
        <p class="sub">Perbarui data diri dan keamanan akun Anda. NIK digunakan sebagai username sehingga tidak dapat diubah.</p>

        <?php if ($berhasil): ?>
            <p class="info" role="status"><?= e($berhasil) ?></p>
        <?php endif; ?>
        <?php if ($galat): ?>
            <p class="galat" role="alert"><?= e($galat) ?></p>
        <?php endif; ?>

        <div class="pengaturan-kartu">
            <div class="pengaturan-samping">
                <div class="pengaturan-avatar"><?= ikon('orang') ?></div>
                <h2><?= e($isi['nama']) ?></h2>
                <p><?= e($u['nik']) ?></p>
                <span class="lencana <?= $u['role'] === 'admin' ? 'berhasil' : '' ?>">
                    <?= $u['role'] === 'admin' ? 'Administrator' : 'Masyarakat' ?>
                </span>
                <p class="pengaturan-kecil">Status akun: <?= $u['status_akun'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?></p>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn">Buka Dashboard Admin</a>
                <?php else: ?>
                    <a href="laporan.php" class="btn">Lihat Laporan Saya</a>
                <?php endif; ?>
            </div>

            <div class="pengaturan-isian">
                <form method="post" action="pengaturan.php" class="pengaturan-form">
                    <?= input_csrf() ?>

                    <h3 class="pengaturan-bagian">Data Akun</h3>
                    <div class="pengaturan-grid">
                        <label class="pengaturan-label">
                            <span>NIK (username)</span>
                            <input class="pengaturan-input" value="<?= e($u['nik']) ?>" readonly aria-readonly="true">
                        </label>
                        <label class="pengaturan-label">
                            <span>Nama Lengkap</span>
                            <input class="pengaturan-input" name="nama" value="<?= e($isi['nama']) ?>" autocomplete="name" required>
                        </label>
                        <label class="pengaturan-label">
                            <span>Email</span>
                            <input class="pengaturan-input" type="email" name="email" value="<?= e($isi['email']) ?>" autocomplete="email" placeholder="opsional">
                        </label>
                        <label class="pengaturan-label">
                            <span>Nomor HP</span>
                            <input class="pengaturan-input" type="tel" name="hp" value="<?= e($isi['hp']) ?>" inputmode="numeric" pattern="08[0-9]{8,11}" autocomplete="tel" required>
                        </label>
                        <label class="pengaturan-label penuh">
                            <span>Alamat</span>
                            <textarea class="pengaturan-input" name="alamat" rows="3" autocomplete="street-address" required><?= e($isi['alamat']) ?></textarea>
                        </label>
                    </div>

                    <h3 class="pengaturan-bagian">Ganti Password <small>Kosongkan jika tidak ingin mengganti</small></h3>
                    <div class="pengaturan-grid">
                        <label class="pengaturan-label">
                            <span>Password Lama</span>
                            <input class="pengaturan-input" type="password" name="password_lama" autocomplete="current-password">
                        </label>
                        <label class="pengaturan-label">
                            <span>Password Baru</span>
                            <input class="pengaturan-input" type="password" name="password_baru" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </label>
                        <label class="pengaturan-label penuh">
                            <span>Konfirmasi Password Baru</span>
                            <input class="pengaturan-input" type="password" name="konfirmasi" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru">
                        </label>
                    </div>

                    <div class="aksi-bawah">
                        <a href="index.php" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>