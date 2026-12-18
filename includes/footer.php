<?php
// Kolom footer berbeda untuk warga dan admin; admin tidak diarahkan ke alur layanan warga.
$isAdmin = (pengguna()['role'] ?? '') === 'admin';
if ($isAdmin) {
    $kolom = [
        'Dashboard' => [
            'Ringkasan'        => 'admin/dashboard.php',
            'Kelola Tagihan'   => 'admin/dashboard.php?hal=tagihan',
            'Pantau Pembayaran'=> 'admin/dashboard.php?hal=pembayaran',
            'Moderasi Laporan' => 'admin/dashboard.php?hal=laporan',
            'Putuskan Berkas'  => 'admin/dashboard.php?hal=berkas',
        ],
        'Akun' => [
            'Pengaturan Profil' => 'pengaturan.php',
        ],
    ];
} else {
    $kolom = [
        'Beranda' => [
            'Profil'  => 'pengaturan.php',
            'Laporan' => 'laporan.php',
            'FaQ'     => 'index.php#faq',
        ],
        'Pemberkasan' => [
            'Surat Pengantar Nikah'     => 'nikah.php',
            'Surat Pengantar Kematian'  => 'kematian.php',
            'Surat Keterangan Domisili' => 'domisili.php',
            'SKTM'                      => 'sktm.php',
            'Pemberkasan UMKM'          => 'umkm.php',
            'Status Berkas'             => 'pemberkasan.php#status',
        ],
        'Tagihan Terpadu' => [
            'BPJS'              => 'bpjs.php',
            'Pajak'             => 'tagihan.php',
            'E-tilang'          => 'etilang.php',
            'Daftar transaksi'  => 'riwayat.php',
        ],
    ];
}
?>
<footer class="footer">
    <div class="wadah">
        <img src="assets/img/logo.png" alt="SORA" class="logo-footer">

        <?php foreach ($kolom as $judul => $menu): ?>
            <div class="footer-kolom">
                <h3><?= e($judul) ?></h3>
                <?php foreach ($menu as $teks => $alamat): ?>
                    <a href="<?= e($alamat) ?>"><?= e($teks) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</footer>
<script src="assets/js/main.js"></script>
<?php if (!empty($snap)): ?>
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="<?= e(midtrans_client_key()) ?>"></script>
<?php endif; ?>
<?php if (!empty($js)): ?>
<?php foreach ((array) $js as $berkasJs): ?>
<script src="<?= e($berkasJs) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
</body>
</html>
