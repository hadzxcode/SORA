<?php
// Bukti bayar digital. Hanya pemilik pembayaran yang dapat melihat. "Unduh PDF" memakai cetak browser.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

$st = $db->prepare("SELECT p.kode_transaksi, p.metode_bayar, p.jumlah_bayar, p.waktu_bayar, b.nomor_bukti, b.kode_verifikasi, t.nomor_tagihan
                    FROM pembayaran p
                    JOIN bukti_bayar b ON b.id_pembayaran = p.id_pembayaran
                    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
                    WHERE p.kode_transaksi = ? AND p.id_pengguna = ? AND p.status = 'berhasil'");
$st->execute([(string) ($_GET['kode'] ?? ''), $saya['id']]);
$b = $st->fetch();
if (!$b) {
    http_response_code(404);
    exit('Bukti bayar tidak ditemukan.');
}
$t = ambil_tagihan($db, $b['nomor_tagihan']);

$judul = 'Bukti Bayar | SORA';
$css = 'assets/css/tagihan.css';
require __DIR__ . '/includes/header.php';
?>

<main class="halaman halaman-bukti">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="riwayat.php">Riwayat Pembayaran</a>/ <span>Bukti Bayar</span>
        </nav>

        <h1>Bukti Bayar</h1>
        <p class="sub">Bukti pembayaran <?= e($t['nama_modul']) ?>. Simpan kode verifikasi untuk memeriksa keaslian bukti ini.</p>

        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Pembayaran memakai Midtrans sandbox. Tidak ada uang sungguhan yang berpindah, dan semua tagihan serta nominal bersifat fiktif.</p>

        <div class="isi-dua">
            <section class="kartu-utama">
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>Simulasi · bukan bukti sah</small><h2>Bukti Pembayaran</h2></div>
                </div>

                <dl class="data" style="margin-top:24px">
                    <div><dt>Nomor bukti</dt><dd><?= e($b['nomor_bukti']) ?></dd></div>
                    <div><dt>Kode verifikasi</dt><dd><?= e($b['kode_verifikasi']) ?></dd></div>
                    <div><dt>Waktu bayar</dt><dd><?= e(tanggal_id($b['waktu_bayar'], true)) ?></dd></div>
                    <div><dt>Metode</dt><dd><?= e(METODE[$b['metode_bayar']][0]) ?></dd></div>
                    <div><dt>Kode transaksi</dt><dd><?= e($b['kode_transaksi']) ?></dd></div>
                    <div><dt>Pembayar</dt><dd><?= e($saya['nama']) ?> · NIK <?= e($saya['nik']) ?></dd></div>
                </dl>

                <h3 class="bagian">Rincian pembayaran</h3>
                <dl class="data" style="margin-top:12px">
                    <div style="grid-column:1/-1"><dt>Tagihan</dt><dd><?= e(label_tagihan($t)) ?></dd></div>
                </dl>
                <?= rincian($t['komponen'], $b['jumlah_bayar']) ?>

                <p class="kotak-abu">
                    <?php if ($t['kode_modul'] === 'PKB'): ?>
                        Aliran dana: pokok PKB ke provinsi, opsen ke kas daerah kabupaten/kota (pendapatan pajak daerah), dan SWDKLLJ ke Jasa Raharja.
                    <?php elseif ($t['kode_modul'] === 'ETILANG'): ?>
                        Aliran dana: Kas Negara sebagai PNBP, dibagi menurut PER-2/PB/2026. Bukan pendapatan APBD.
                    <?php elseif ($t['kode_modul'] === 'BPJS'): ?>
                        Aliran dana: dana jaminan sosial (pusat). Bukan pendapatan APBD.
                    <?php else: ?>
                        Aliran dana: kas daerah kabupaten, menjadi pendapatan APBD.
                    <?php endif; ?>
                    Dokumen ini dibuat dari transaksi Midtrans sandbox dan tidak berlaku sebagai bukti pembayaran yang sah.
                </p>
            </section>

            <aside class="panel no-cetak">
                <h2>Aksi</h2>
                <a class="btn" href="bukti_pdf.php?kode=<?= urlencode($b['kode_transaksi']) ?>">Unduh PDF</a>
                <button type="button" class="btn abu" style="margin-top:8px" onclick="print()">Cetak halaman</button>
                <ul style="margin-top:20px">
                    <li>Bukti juga tersimpan di Riwayat Pembayaran.</li>
                    <li>Kode verifikasi dipakai untuk memeriksa keaslian bukti.</li>
                    <li>"Unduh PDF" menghasilkan berkas PDF; "Cetak halaman" memakai pencetak/browser.</li>
                </ul>
            </aside>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>