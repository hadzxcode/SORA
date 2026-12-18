<?php
require_once __DIR__ . '/sesi.php';
// Halaman boleh mengisi $judul dan $css (alamat stylesheet tambahan) sebelum memanggil file ini
$saya = pengguna();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (!empty($baseHref)): ?><base href="<?= e($baseHref) ?>"><?php endif; ?>
    <title><?= e($judul ?? 'SORA | Smart One Stop Regional Access') ?></title>
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=hero-full-14">
    <?php if (!empty($css)): ?>
        <?php foreach ((array) $css as $berkasCss): ?>
            <link rel="stylesheet" href="<?= e($berkasCss) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
<p class="simulasi">Simulasi: data dan angka APBD hanya contoh</p>

<header class="navbar">
    <div class="navbar-isi">
        <a href="<?= ($saya['role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'index.php' ?>"><img src="assets/img/logo.png" alt="SORA" class="logo"></a>

        <?php if (($saya['role'] ?? '') !== 'admin'): ?>
        <button type="button" class="burger" aria-label="Menu" aria-expanded="false" aria-controls="menu"><span></span></button>

        <nav class="menu" id="menu">
                <a href="index.php">Home</a>
                <a href="index.php#tentang">Tentang</a>
                <a href="index.php#apbd">APBD</a>
                <a href="index.php#faq">FAQ</a>
        </nav>
        <?php endif; ?>

        <div class="aksi">
            <?php if ($saya): ?>
                <a href="notifikasi.php" class="lonceng" aria-label="Notifikasi"><?= ikon('lonceng') ?></a>
                <a href="pengaturan.php" class="avatar" aria-label="Pengaturan akun <?= e($saya['nama']) ?>" title="Pengaturan akun"><?= ikon('orang') ?></a>
                <form method="post" action="keluar.php" class="keluar-form">
                    <?= input_csrf() ?>
                    <button type="submit" class="keluar">Keluar</button>
                </form>
            <?php else: ?>
                <a href="masuk.php" class="nav-btn">Masuk</a>
                <a href="daftar.php" class="nav-btn utama">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>