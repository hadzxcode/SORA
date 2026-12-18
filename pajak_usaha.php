<?php
// Pembayaran Pajak Usaha (PBJT makanan dan minuman), 4 langkah: 1 Cek Tagihan, 2 Rincian Pajak, 3 Pembayaran, 4 Selesai
// Aturan pemilik: hanya pemilik tagihan yang dapat mencari, melihat, dan membayar.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$nomor = (string) ($_GET['t'] ?? '');
$galat = '';
$isi = ['npwpd' => ''];
$t = null;
$bayar = null;

// ---- Langkah 1: cari lewat NPWPD, hanya di antara tagihan milik sendiri (PU-01, PU-02)
if ($langkah === 1 && isset($_GET['npwpd'])) {
    $isi['npwpd'] = trim((string) $_GET['npwpd']);
    // tanda titik, strip, dan spasi diabaikan: "P.1.0012345.19.001" sama dengan "P1001234519001"
    $pengenal = preg_replace('/[^A-Z0-9]/', '', strtoupper($isi['npwpd']));

    if (!preg_match('/^[A-Z0-9]{8,20}$/', $pengenal)) {
        $galat = 'Format NPWPD belum benar. Contoh: P.1.0012345.19.001.';
    } else {
        // masa pajak tertunggak paling lama didahulukan; bila semuanya sudah lunas, tampilkan yang terbaru
        $st = $db->prepare("SELECT t.nomor_tagihan FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE m.kode_modul = 'PAJAK_USAHA' AND t.pengenal = ? AND t.id_pengguna = ? AND t.status <> 'dibatalkan'
                            ORDER BY (t.status = 'belum_bayar') DESC,
                                     IF(t.status = 'belum_bayar', t.jatuh_tempo, NULL) ASC,
                                     t.jatuh_tempo DESC
                            LIMIT 1");
        $st->execute([$pengenal, $saya['id']]);
        $ketemu = $st->fetchColumn();
        if ($ketemu) {
            header('Location: pajak_usaha.php?langkah=2&t=' . urlencode($ketemu));
            exit;
        }
        // pesan sama untuk "tidak ada" dan "milik orang lain": tidak membocorkan keberadaan data (MB-UM-02)
        $galat = 'Data usaha dan tagihan tidak ditemukan.';
    }
}

// ---- Langkah 2 dan 3 butuh tagihan Pajak Usaha milik pengguna yang login
if ($langkah === 2 || $langkah === 3) {
    $t = ambil_tagihan($db, $nomor);
    if (!$t || $t['kode_modul'] !== 'PAJAK_USAHA' || !boleh_akses($t, $saya['id'])) {
        header('Location: pajak_usaha.php');
        exit;
    }
}

// ---- Langkah 3: proses pembayaran (POST)
if ($langkah === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    mulai_checkout_midtrans($db, $nomor, $saya['id'], $galat);
}

// ---- Langkah 4: hanya pemilik pembayaran yang boleh melihat
if ($langkah === 4) {
    $st = $db->prepare("SELECT p.kode_transaksi, p.metode_bayar, p.jumlah_bayar, p.waktu_bayar, b.nomor_bukti, b.kode_verifikasi, t.nomor_tagihan
                        FROM pembayaran p
                        JOIN bukti_bayar b ON b.id_pembayaran = p.id_pembayaran
                        JOIN tagihan t ON t.id_tagihan = p.id_tagihan
                        WHERE p.kode_transaksi = ? AND p.id_pengguna = ? AND p.status = 'berhasil'");
    $st->execute([(string) ($_GET['k'] ?? ''), $saya['id']]);
    $bayar = $st->fetch();
    if (!$bayar) {
        header('Location: pajak_usaha.php');
        exit;
    }
    $t = ambil_tagihan($db, $bayar['nomor_tagihan']);
    if ($t['kode_modul'] !== 'PAJAK_USAHA') {
        header('Location: pajak_usaha.php');
        exit;
    }
}

$d = $t['rinci'] ?? [];
$bisaBayar = $t && in_array($t['status'], ['belum_bayar', 'menunggu'], true);
$lewatTempo = $bisaBayar && $t['jatuh_tempo'] < date('Y-m-d');
$npwpd = $d['npwpd'] ?? ($t['pengenal'] ?? '');
$namaLangkah = [1 => 'Cek Tagihan', 2 => 'Rincian Pajak', 3 => 'Pembayaran', 4 => 'Selesai'];

$judul = 'Pajak Usaha | SORA';
$css = 'assets/css/tagihan.css';
$checkout = null;
if ($langkah === 3 && $bisaBayar) {
    $js = 'assets/js/midtrans.js';
    $snap = true;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        try {
            $checkout = siap_checkout_midtrans($db, $nomor, $saya['id']);
        } catch (Throwable $ex) {
            error_log('Siap checkout Midtrans gagal: ' . $ex->getMessage());
            $galat = 'Pembayaran Midtrans belum dapat dimulai. Coba muat ulang halaman.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="pajak_usaha.php">Pajak Usaha</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Pajak Usaha</h1>
        <p class="sub">Bayar pajak makanan dan minuman (PBJT) usaha Anda dengan NPWPD. Bayar sebelum jatuh tempo agar terhindar dari denda.</p>

        <ol class="langkah" aria-label="Tahapan pembayaran">
            <?php foreach ($namaLangkah as $no => $nama): ?>
                <li<?= $no === $langkah ? ' class="aktif" aria-current="step"' : '' ?>>
                    <span><?= $no < $langkah ? ikon('centang') : $no ?></span><?= e($nama) ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Pembayaran memakai Midtrans sandbox. Tidak ada uang sungguhan yang berpindah, dan semua tagihan serta nominal bersifat fiktif.</p>

        <div class="isi-dua">
            <section class="kartu-utama">

<?php if ($langkah === 1): ?>
                <div class="judul-kartu">
                    <?= ikon('kartu') ?>
                    <div><small>Pajak daerah · PBJT makanan dan minuman</small><h2>Cek pajak usaha</h2></div>
                </div>
                <p class="petunjuk">Masukkan NPWPD usaha Anda. Sistem menampilkan tagihan pajak makanan dan minuman (PBJT) yang tertaut ke akun Anda.</p>

                <form method="get" action="pajak_usaha.php">
                    <div class="isian">
                        <label style="flex-basis:100%">NPWPD
                            <input name="npwpd" placeholder="Contoh: P.1.0012345.19.001" maxlength="30" value="<?= e($isi['npwpd']) ?>" autocomplete="off" required>
                        </label>
                    </div>
                    <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                    <div class="aksi-bawah">
                        <a href="tagihan.php" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Cek pajak</button>
                    </div>
                </form>

<?php elseif ($langkah === 2): ?>
                <div class="judul-kartu">
                    <?= ikon('kartu') ?>
                    <div><small>Pajak daerah · PBJT makanan dan minuman</small><h2>Rincian pajak usaha</h2></div>
                </div>
                <p class="petunjuk">Periksa data usaha sebelum membayar.</p>

                <dl class="data">
                    <div><dt>NPWPD</dt><dd><?= e($npwpd) ?></dd></div>
                    <div><dt>Nama usaha</dt><dd><?= e($d['nama_usaha'] ?? '-') ?></dd></div>
                    <div><dt>Jenis usaha</dt><dd><?= e($d['jenis_usaha'] ?? '-') ?></dd></div>
                    <div><dt>Alamat usaha</dt><dd><?= e($d['alamat_usaha'] ?? '-') ?></dd></div>
                    <div><dt>Masa pajak</dt><dd><?= e($d['masa_pajak'] ?? $t['periode']) ?></dd></div>
                    <div><dt>Jatuh tempo</dt><dd><?= e(tanggal_id($t['jatuh_tempo'])) ?> <?= $lewatTempo ? lencana('gagal', 'Lewat jatuh tempo') : '' ?></dd></div>
                </dl>

                <h3 class="bagian">Rincian</h3>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                <?php endif; ?>
                <div class="aksi-bawah">
                    <a href="pajak_usaha.php" class="btn abu">Kembali</a>
                    <?php if ($bisaBayar): ?>
                        <a href="pajak_usaha.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn">Lanjut ke pembayaran</a>
                    <?php endif; ?>
                </div>

<?php elseif ($langkah === 3): ?>
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>Pajak daerah · PBJT makanan dan minuman</small><h2>Bayar sekarang</h2></div>
                </div>
                <p class="petunjuk">Metode pembayaran dipilih sendiri di halaman Midtrans. Pastikan jumlah yang dibayar sama persis dengan total tagihan.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="pajak_usaha.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form id="form-bayar-snap" method="post" action="pajak_usaha.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>"
                          data-nomor="<?= e($t['nomor_tagihan']) ?>" data-selesai="pajak_usaha.php"
                          data-kode="<?= e($checkout['kode'] ?? '') ?>" data-token="<?= e($checkout['token'] ?? '') ?>">
                        <?= input_csrf() ?>
                        <dl class="data">
                            <div><dt>Kode transaksi</dt><dd><?= e($checkout['kode'] ?? '-') ?></dd></div>
                            <div><dt>Status</dt><dd><?= $checkout ? lencana('pending', 'Menunggu pembayaran') : lencana('gagal', 'Belum siap') ?></dd></div>
                            <div><dt>Total pembayaran</dt><dd><?= e(rupiah($t['total_tagihan'])) ?></dd></div>
                        </dl>
                        <p class="kotak-abu" style="font-size:13px">Popup Midtrans akan terbuka setelah tombol ditekan. Pilih metode pembayaran di sana.</p>
                        <?php if ($checkout): ?>
                            <p style="margin-top:10px"><a href="midtrans/checkout.php?k=<?= urlencode($checkout['kode']) ?>" class="tautan">Lihat detail transaksi atau batalkan</a></p>
                        <?php endif; ?>
                        <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                        <p id="galat-snap" class="galat" role="alert" hidden></p>
                        <div class="aksi-bawah">
                            <a href="pajak_usaha.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a>
                            <button type="submit" id="bayar-snap" class="btn">Bayar sekarang · <?= e(rupiah($t['total_tagihan'])) ?></button>
                        </div>
                    </form>
                <?php endif; ?>

<?php else: ?>
                <div class="sukses">
                    <?= ikon('centang') ?>
                    <h2>Pembayaran berhasil</h2>
                    <p class="petunjuk" style="margin:8px 0 0"><?= e(label_tagihan($t)) ?></p>
                    <div class="status-baris">
                        <div>Status pembayaran<?= lencana('berhasil', 'Berhasil') ?></div>
                        <div>Status tagihan<?= lencana('berhasil', STATUS_TAGIHAN[$t['status']]) ?></div>
                    </div>
                </div>

                <dl class="data kotak-bukti">
                    <div><dt>Nomor bukti</dt><dd><?= e($bayar['nomor_bukti']) ?></dd></div>
                    <div><dt>Kode verifikasi</dt><dd><?= e($bayar['kode_verifikasi']) ?></dd></div>
                    <div><dt>Waktu bayar</dt><dd><?= e(tanggal_id($bayar['waktu_bayar'], true)) ?></dd></div>
                    <div><dt>Metode</dt><dd><?= e(METODE[$bayar['metode_bayar']][0]) ?></dd></div>
                    <div><dt>Jumlah dibayar</dt><dd><?= e(rupiah($bayar['jumlah_bayar'])) ?></dd></div>
                    <div><dt>Kode transaksi</dt><dd><?= e($bayar['kode_transaksi']) ?></dd></div>
                </dl>

                <div class="langkah-lanjut">
                    <h3 class="bagian" style="margin-top:0">Langkah berikutnya</h3>
                    <ol>
                        <li>Simpan bukti bayar. Bukti juga tersedia di Riwayat transaksi.</li>
                        <li>Status pajak usaha diperbarui oleh Bapenda (simulasi).</li>
                    </ol>
                </div>
                <div class="aksi-bawah aksi-tengah">
                    <a href="tagihan.php" class="btn abu">Kembali ke Tagihan Terpadu</a>
                    <a href="bukti.php?kode=<?= urlencode($bayar['kode_transaksi']) ?>" class="btn abu">Lihat bukti</a>
                    <a href="bukti_pdf.php?kode=<?= urlencode($bayar['kode_transaksi']) ?>" class="btn">Unduh PDF</a>
                </div>
<?php endif; ?>

            </section>

<?php if ($langkah === 1): ?>
            <aside class="panel">
                <h2>Perlu diketahui</h2>
                <ul>
                    <li>Pajak usaha pada simulasi ini dibatasi pada PBJT makanan dan minuman.</li>
                    <li>Data usaha dan NPWPD bersifat fiktif.</li>
                </ul>
            </aside>
<?php elseif ($langkah === 3): ?>
            <aside class="panel">
                <h2>Ringkasan tagihan</h2>
                <p class="kecil" style="margin-top:0">PBJT makanan dan minuman</p>
                <p class="tebal"><?= e($d['nama_usaha'] ?? '') ?> · NPWPD <?= e($npwpd) ?> · <?= e($t['periode']) ?></p>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
            </aside>
<?php else: ?>
            <?= kotak_aliran('PAJAK_USAHA') ?>
<?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>