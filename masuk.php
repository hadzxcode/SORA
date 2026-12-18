<?php
require_once __DIR__ . '/includes/sesi.php';

// Alamat tujuan setelah login: hanya halaman SORA sendiri (cegah pengalihan ke situs lain)
function tujuan_aman(string $next): string
{
    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.-]*)?$/', $next) ? $next : '';
}

$pesan = isset($_GET['daftar']) ? 'Akun berhasil dibuat. Silakan masuk.' : (isset($_GET['reset']) ? 'Password berhasil diganti. Silakan masuk.' : '');
$nik = '';
$next = tujuan_aman((string) ($_GET['next'] ?? $_POST['next'] ?? ''));

if (pengguna()) {
    header('Location: ' . (pengguna()['role'] === 'admin' ? 'admin/dashboard.php' : ($next ?: 'index.php')));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nik = substr(trim((string) ($_POST['nik'] ?? '')), 0, 64);
    $password = (string) ($_POST['password'] ?? '');
    $passwordValidInput = strlen($password) <= 72;
    $pdo = db();

    try {
        $pdo->beginTransaction();
        // Rate limit per pasangan IP+NIK (8 percobaan/15 menit) dan per IP global (60/15 menit).
        // Identitas disimpan sebagai hash; IP/NIK mentah tidak masuk ke tabel rate limit.
        $ipHash = hash('sha256', ip_klien());
        $nikHash = hash('sha256', strtoupper($nik));
        $pdo->exec('DELETE FROM login_rate_limits WHERE window_started < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 250');
        $pdo->prepare('INSERT IGNORE INTO login_rate_limits (ip_hash, identity_hash, window_started, attempts) VALUES (?, ?, NOW(), 0)')
            ->execute([$ipHash, $nikHash]);
        $stLimit = $pdo->prepare('SELECT window_started, attempts FROM login_rate_limits WHERE ip_hash = ? AND identity_hash = ? FOR UPDATE');
        $stLimit->execute([$ipHash, $nikHash]);
        $batas = $stLimit->fetch();

        if (!$batas || strtotime((string) $batas['window_started']) < time() - 900) {
            $pdo->prepare('UPDATE login_rate_limits SET window_started = NOW(), attempts = 0 WHERE ip_hash = ? AND identity_hash = ?')
                ->execute([$ipHash, $nikHash]);
            $percobaanPasangan = 0;
        } else {
            $percobaanPasangan = (int) $batas['attempts'];
        }
        $stIp = $pdo->prepare('SELECT COALESCE(SUM(attempts), 0) FROM login_rate_limits
                               WHERE ip_hash = ? AND window_started >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $stIp->execute([$ipHash]);
        $percobaanIp = (int) $stIp->fetchColumn();

        // Batas per akun, agar tebakan dari banyak IP juga tertahan.
        $stAkun = $pdo->prepare('SELECT COALESCE(SUM(attempts), 0) FROM login_rate_limits
                                 WHERE identity_hash = ? AND window_started >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $stAkun->execute([$nikHash]);
        $percobaanAkun = (int) $stAkun->fetchColumn();

        if ($percobaanPasangan >= 8 || $percobaanIp >= 60 || $percobaanAkun >= 30) {
            $pdo->commit();
            http_response_code(429);
            header('Retry-After: 900');
            $pesan = 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.';
        } else {
            $u = null;
            if (preg_match('/^\d{16}$/', $nik)) {
                $st = $pdo->prepare('SELECT id_pengguna, nik, nama_lengkap, password_hash, role, status_akun FROM pengguna WHERE nik = ?');
                $st->execute([$nik]);
                $u = $st->fetch();
            }
            $berhasilMasuk = $passwordValidInput && $u && $u['status_akun'] === 'aktif'
                && password_verify($password, $u['password_hash']);

            if ($berhasilMasuk) {
                $pdo->prepare('UPDATE login_rate_limits SET window_started = NOW(), attempts = 0 WHERE ip_hash = ? AND identity_hash = ?')
                    ->execute([$ipHash, $nikHash]);
            } else {
                $pdo->prepare('UPDATE login_rate_limits SET attempts = attempts + 1 WHERE ip_hash = ? AND identity_hash = ?')
                    ->execute([$ipHash, $nikHash]);
            }
            $pdo->commit();

            if ($berhasilMasuk) {
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['pengguna'] = ['id' => (int) $u['id_pengguna'], 'nik' => $u['nik'], 'nama' => $u['nama_lengkap'], 'role' => $u['role']];
                header('Location: ' . ($u['role'] === 'admin' ? 'admin/dashboard.php' : ($next ?: 'index.php')));
                exit;
            }
            $pesan = 'NIK atau password salah, atau akun tidak aktif.';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Proses masuk gagal: ' . $ex->getMessage());
        http_response_code(503);
        $pesan = 'Layanan masuk sementara tidak tersedia. Coba lagi sebentar.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | SORA</title>
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css?v=10">
</head>
<body class="halaman-auth">
<main class="auth-kartu">
    <a href="index.php" class="auth-kembali"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>Beranda</a>
    <section class="auth-sambutan">
        <div class="sambutan-teks">
            <h1>SELAMAT DATANG</h1>
            <strong>Smart One-Stop Regional Access</strong>
            <p>Masuk untuk membayar tagihan, mengajukan berkas, dan memantau laporan Anda dari satu tempat.</p>
        </div>
    </section>

    <section class="auth-isian">
        <a href="index.php" class="auth-logo"><img src="assets/img/logo.png" alt="SORA, kembali ke beranda"></a>
        <h2>Masuk</h2>

        <form method="post" class="auth-form">
            <?= input_csrf() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="kolom">
                <label for="nik">Username</label>
                <small id="bantuan-nik">Username berisi NIK yang sudah terdaftar</small>
                <div class="masukan">
                    <?= ikon('orang') ?>
                    <input type="text" id="nik" name="nik" placeholder="Masukkan NIK" value="<?= e($nik) ?>" inputmode="numeric" maxlength="16"
                           pattern="[0-9]{16}" title="NIK berisi 16 angka" autocomplete="username"
                           aria-describedby="bantuan-nik" required>
                </div>
            </div>

            <div class="kolom">
                <label for="password">Password</label>
                <div class="masukan">
                    <?= ikon('gembok') ?>
                    <input type="password" id="password" name="password" placeholder="Masukkan password"
                           autocomplete="current-password" required>
                    <button type="button" class="lihat" aria-pressed="false">LIHAT</button>
                </div>
                <a href="reset.php" class="reset">Reset Password</a>
            </div>

            <button type="submit" class="auth-tombol">Masuk</button>
            <p class="pesan" role="status"><?= e($pesan) ?></p>
        </form>

        <div class="akun-demo">
            <p>Akun demo untuk juri, klik untuk mengisi</p>
            <div>
                <?php foreach ([['Admin', '3319010101900001', 'admin12345', 'perisai'], ['Warga', '3319020202950002', 'warga12345', 'orang']] as [$peran, $u, $s, $gbr]): ?>
                    <button type="button" onclick="nik.value='<?= $u ?>';password.value='<?= $s ?>'">
                        <b><?= ikon($gbr) ?> <?= $peran ?></b>
                        <span><?= $u ?></span>
                        <span><?= $s ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="pindah">Belum memiliki akun? <a href="daftar.php">Daftar Sekarang</a></p>
    </section>
</main>
<script src="assets/js/auth.js"></script>
</body>
</html>