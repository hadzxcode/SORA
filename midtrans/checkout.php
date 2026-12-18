<?php
// Halaman checkout Midtrans Snap. Pembayaran dibuat di langkah 3 modul, lalu diarahkan ke sini.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/bayar.php';

$saya = wajib_login();
$db = db();
$kode = (string) ($_GET['k'] ?? '');

$st = $db->prepare("SELECT p.kode_transaksi, p.metode_bayar, p.jumlah_bayar, p.status AS status_bayar,
                           p.waktu_bayar, t.nomor_tagihan, t.pengenal, t.periode, t.status AS status_tagihan,
                           m.kode_modul, m.nama_modul, b.nomor_bukti, b.kode_verifikasi
                    FROM pembayaran p
                    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
                    JOIN modul_tagihan m ON m.id_modul = t.id_modul
                    LEFT JOIN bukti_bayar b ON b.id_pembayaran = p.id_pembayaran
                    WHERE p.kode_transaksi = ? AND p.id_pengguna = ?");
$st->execute([$kode, $saya['id']]);
$p = $st->fetch();
if (!$p) {
    header('Location: tagihan.php');
    exit;
}

$halamanModul = HALAMAN_MODUL[$p['kode_modul']] ?? 'tagihan.php';
// Location header di PHP tidak memakai <base>, jadi pakai URL absolut.
$kembali = rtrim(sora_base_url(), '/') . '/' . $halamanModul . '?langkah=2&t=' . urlencode($p['nomor_tagihan']);
$token = (string) ($_SESSION['snap_' . $kode] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan'])) {
    cek_csrf();
    midtrans_batalkan($db, $kode, $saya['id']);
    unset($_SESSION['snap_' . $kode]);
    header('Location: ' . $kembali);
    exit;
}

$judul = 'Pembayaran Midtrans | SORA';
$css = 'assets/css/tagihan.css';
$baseHref = sora_base_url(); // header/footer memakai path relatif terhadap akar aplikasi
$redirectUrl = (string) ($_SESSION['snap_url_' . $kode] ?? '');
require __DIR__ . '/../includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <span>Pembayaran</span>
        </nav>

        <h1>Pembayaran Midtrans</h1>
        <p class="sub">Transaksi sandbox melalui Midtrans Snap. Tidak ada uang sungguhan yang berpindah.</p>

        <div class="isi-dua">
            <section class="kartu-utama">

<?php if ($p['status_bayar'] === 'berhasil'): ?>
                <div class="sukses">
                    <?= ikon('centang') ?>
                    <h2>Pembayaran berhasil</h2>
                    <p class="petunjuk" style="margin:8px 0 0"><?= e($p['nama_modul']) ?> · <?= e($p['pengenal']) ?> · <?= e($p['periode']) ?></p>
                    <div class="status-baris">
                        <div>Status pembayaran<?= lencana('berhasil', 'Berhasil') ?></div>
                        <div>Status tagihan<?= lencana('berhasil', STATUS_TAGIHAN[$p['status_tagihan']]) ?></div>
                    </div>
                </div>

                <dl class="data kotak-bukti">
                    <div><dt>Nomor bukti</dt><dd><?= e($p['nomor_bukti'] ?? '-') ?></dd></div>
                    <div><dt>Kode verifikasi</dt><dd><?= e($p['kode_verifikasi'] ?? '-') ?></dd></div>
                    <div><dt>Waktu bayar</dt><dd><?= e(tanggal_id($p['waktu_bayar'], true)) ?></dd></div>
                    <div><dt>Metode</dt><dd><?= e(METODE[$p['metode_bayar']][0] ?? $p['metode_bayar']) ?></dd></div>
                    <div><dt>Jumlah dibayar</dt><dd><?= e(rupiah($p['jumlah_bayar'])) ?></dd></div>
                    <div><dt>Kode transaksi</dt><dd><?= e($kode) ?></dd></div>
                </dl>

                <div class="aksi-bawah aksi-tengah">
                    <a href="tagihan.php" class="btn abu">Kembali ke Tagihan Terpadu</a>
                    <?php if ($p['nomor_bukti']): ?>
                        <a href="bukti.php?kode=<?= urlencode($kode) ?>" class="btn abu">Lihat bukti</a>
                        <a href="bukti_pdf.php?kode=<?= urlencode($kode) ?>" class="btn">Unduh PDF</a>
                    <?php else: ?>
                        <a href="<?= e($halamanModul) ?>?langkah=4&k=<?= urlencode($kode) ?>" class="btn">Lihat rincian</a>
                    <?php endif; ?>
                </div>

<?php elseif ($p['status_bayar'] === 'pending'): ?>
                <div class="judul-kartu">
                    <?= ikon('kartu') ?>
                    <div><small>Midtrans Snap · sandbox</small><h2>Detail transaksi</h2></div>
                </div>
                <p class="petunjuk">Berikut detail transaksi Anda. Jika pembayaran belum selesai, klik tombol untuk membuka Midtrans.</p>

                <dl class="data">
                    <div><dt>Tagihan</dt><dd><?= e($p['nama_modul']) ?> · <?= e($p['pengenal']) ?> · <?= e($p['periode']) ?></dd></div>
                    <div><dt>Total</dt><dd><?= e(rupiah($p['jumlah_bayar'])) ?></dd></div>
                    <div><dt>Kode transaksi</dt><dd><?= e($kode) ?></dd></div>
                    <div><dt>Status</dt><dd><?= lencana('pending', 'Menunggu pembayaran') ?></dd></div>
                </dl>

                <p class="kotak-abu" style="font-size:13px">Gunakan nomor kartu dan nomor HP palsu saat mengisi di halaman Midtrans. Semua transaksi bersifat simulasi.</p>

                <?php if ($redirectUrl !== ''): ?>
                    <p style="margin-top:12px"><a href="<?= e($redirectUrl) ?>" target="_blank" rel="noopener" class="tautan">Buka halaman pembayaran Midtrans di tab baru</a></p>
                <?php endif; ?>

                <?php if ($token !== ''): ?>
                    <div class="aksi-bawah aksi-tengah" style="margin-top:18px">
                        <button type="button" id="bayar-snap" class="btn">Buka pembayaran Midtrans</button>
                        <button type="button" id="cek-status" class="btn abu">Cek status</button>
                    </div>
                    <p id="galat-snap" class="galat" role="alert" hidden></p>
                <?php else: ?>
                    <p class="info" role="status">Sesi pembayaran berakhir. Batalkan transaksi ini lalu ulangi dari halaman tagihan.</p>
                <?php endif; ?>

                <form method="post" action="midtrans/checkout.php?k=<?= urlencode($kode) ?>" style="margin-top:14px">
                    <?= input_csrf() ?>
                    <button type="submit" name="batalkan" value="1" class="btn abu">Batalkan &amp; ulangi</button>
                </form>

<?php else: ?>
                <div class="judul-kartu">
                    <?= ikon('peringatan') ?>
                    <div><small>Midtrans Snap · sandbox</small><h2>Pembayaran tidak berhasil</h2></div>
                </div>
                <p class="info" role="status">Status transaksi: <strong><?= e(STATUS_BAYAR[$p['status_bayar']] ?? $p['status_bayar']) ?></strong>. Tagihan dapat dibayar lagi.</p>
                <dl class="data">
                    <div><dt>Kode transaksi</dt><dd><?= e($kode) ?></dd></div>
                    <div><dt>Tagihan</dt><dd><?= e($p['nama_modul']) ?> · <?= e($p['pengenal']) ?></dd></div>
                </dl>
                <div class="aksi-bawah aksi-tengah">
                    <a href="tagihan.php" class="btn abu">Kembali ke Tagihan Terpadu</a>
                    <a href="<?= e($kembali) ?>" class="btn">Bayar lagi</a>
                </div>
<?php endif; ?>

            </section>

            <aside class="panel">
                <h2>Ringkasan</h2>
                <p class="kecil" style="margin-top:0">Midtrans sandbox</p>
                <p class="tebal"><?= e($p['nama_modul']) ?> · <?= e($p['periode']) ?></p>
                <div class="baris-rp total"><span>Total</span><strong><?= e(rupiah($p['jumlah_bayar'])) ?></strong></div>
                <p class="kecil">Jangan tutup halaman ini sebelum status berubah menjadi Berhasil.</p>
                <p class="kecil">Jika webhook belum dapat diakses dari localhost, tombol <strong>Cek status</strong> akan menanyakan status langsung ke Midtrans.</p>
            </aside>
        </div>
    </div>
</main>

<?php if ($p['status_bayar'] === 'pending' && $token !== ''): ?>
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="<?= e(midtrans_client_key()) ?>"></script>
<script>
(function () {
    const kode = <?= json_encode($kode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const token = <?= json_encode($token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const tombol = document.getElementById('bayar-snap');
    const pesan = document.getElementById('galat-snap');

    function tampilGalat(teks) {
        pesan.textContent = teks;
        pesan.hidden = false;
    }

    function cekStatus(percobaan) {
        const ke = percobaan || 0;
        fetch('midtrans/status.php?k=' + encodeURIComponent(kode))
            .then(r => r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)))
            .then(j => {
                if ((!j.pembayaran || j.pembayaran === 'pending') && ke < 3) {
                    setTimeout(() => cekStatus(ke + 1), 1500);
                } else {
                    location.reload();
                }
            })
            .catch(() => {
                tampilGalat('Status belum sempat diperbarui. Silakan klik Cek status beberapa saat lagi.');
                tombol.disabled = false;
            });
    }

    function bukaSnap() {
        tombol.disabled = true;
        pesan.hidden = true;
        if (typeof snap === 'undefined') {
            tampilGalat('Snap.js gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
            tombol.disabled = false;
            return;
        }
        snap.pay(token, {
            onSuccess: function () { cekStatus(); },
            onPending: function () { cekStatus(); },
            onError: function () {
                tampilGalat('Pembayaran ditolak Midtrans. Coba metode lain.');
                tombol.disabled = false;
            },
            onClose: function () {
                tombol.disabled = false;
            }
        });
    }

    tombol.addEventListener('click', bukaSnap);
    document.getElementById('cek-status').addEventListener('click', function () {
        this.disabled = true;
        cekStatus();
    });

})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
