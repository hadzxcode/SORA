<?php
// Pembayaran PKB, 4 langkah: 1 Cek Tagihan, 2 Rincian Pajak, 3 Pembayaran, 4 Selesai
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$nomor = (string) ($_GET['t'] ?? '');
$galat = '';
$isi = ['wilayah' => '', 'nomor' => '', 'akhir' => ''];
$t = null;
$bayar = null;

// ---- Langkah 1: cari tagihan lewat nomor polisi (PKB-01, PKB-02)
if ($langkah === 1 && isset($_GET['wilayah'])) {
    $isi = [
        'wilayah' => strtoupper(trim((string) $_GET['wilayah'])),
        'nomor'   => trim((string) ($_GET['nomor'] ?? '')),
        'akhir'   => strtoupper(trim((string) ($_GET['akhir'] ?? ''))),
    ];
    if (!preg_match('/^[A-Z]{1,2}$/', $isi['wilayah']) || !preg_match('/^\d{1,4}$/', $isi['nomor']) || !preg_match('/^[A-Z]{1,3}$/', $isi['akhir'])) {
        $galat = 'Format nomor polisi belum benar. Contoh: K 1234 AB.';
    } else {
        $st = $db->prepare("SELECT t.nomor_tagihan FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE m.kode_modul = 'PKB' AND t.pengenal = ? AND t.id_pengguna = ? AND t.status <> 'dibatalkan'
                            ORDER BY (t.status = 'belum_bayar') DESC, t.jatuh_tempo DESC LIMIT 1");
        $st->execute([$isi['wilayah'] . $isi['nomor'] . $isi['akhir'], $saya['id']]);
        $ketemu = $st->fetchColumn();
        if ($ketemu) {
            header('Location: pkb.php?langkah=2&t=' . urlencode($ketemu));
            exit;
        }
        // pesan sama untuk semua kegagalan, tidak membuka data lain (MB-UM-02)
        $galat = 'Data tagihan untuk nomor polisi tersebut tidak ditemukan.';
    }
}

// ---- Langkah 2 dan 3 butuh tagihan PKB yang valid
if ($langkah === 2 || $langkah === 3) {
    $t = ambil_tagihan($db, $nomor);
    if (!$t || $t['kode_modul'] !== 'PKB' || !boleh_akses($t, $saya['id'])) {
        header('Location: pkb.php');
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
        header('Location: pkb.php');
        exit;
    }
    $t = ambil_tagihan($db, $bayar['nomor_tagihan']);
}

$d = $t['rinci'] ?? [];
$bisaBayar = $t && in_array($t['status'], ['belum_bayar', 'menunggu'], true);
$lewatTempo = $bisaBayar && $t['jatuh_tempo'] < date('Y-m-d');
$namaLangkah = [1 => 'Cek Tagihan', 2 => 'Rincian Pajak', 3 => 'Pembayaran', 4 => 'Selesai'];

$judul = 'PKB | SORA';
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
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="pkb.php">PKB</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>PKB</h1>
        <p class="sub">Bayar pajak tahunan kendaraan bermotor dengan nomor polisi. Bayar sebelum masa pajak di STNK berakhir.</p>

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
                    <?= ikon('mobil') ?>
                    <div><small>Pajak daerah · PKB</small><h2>Cek pajak kendaraan</h2></div>
                </div>
                <p class="petunjuk">Masukkan nomor polisi sesuai STNK. Sistem menampilkan rincian PKB dan SWDKLLJ.</p>

                <form method="get" action="pkb.php">
                    <div class="isian">
                        <label>Kode wilayah
                            <input name="wilayah" placeholder="Contoh: K" maxlength="2" pattern="[A-Za-z]{1,2}" value="<?= e($isi['wilayah']) ?>" autocomplete="off" required>
                        </label>
                        <label>Nomor
                            <input name="nomor" placeholder="Contoh: 1234" maxlength="4" inputmode="numeric" pattern="[0-9]{1,4}" value="<?= e($isi['nomor']) ?>" autocomplete="off" required>
                        </label>
                        <label style="flex-basis:100%">Kode akhir
                            <input name="akhir" placeholder="Contoh: AB" maxlength="3" pattern="[A-Za-z]{1,3}" value="<?= e($isi['akhir']) ?>" autocomplete="off" required>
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
                    <?= ikon('mobil') ?>
                    <div><small>Pajak daerah · PKB</small><h2>Rincian pajak kendaraan</h2></div>
                </div>
                <p class="petunjuk">Periksa data kendaraan sebelum membayar.</p>

                <dl class="data">
                    <div><dt>Nomor polisi</dt><dd><?= e($d['nomor_polisi'] ?? $t['pengenal']) ?></dd></div>
                    <div><dt>Nama pemilik</dt><dd><?= e($d['nama_pemilik'] ?? '-') ?></dd></div>
                    <div><dt>Merek dan tipe</dt><dd><?= e($d['merek_tipe'] ?? '-') ?></dd></div>
                    <div><dt>Tahun pembuatan</dt><dd><?= e((string) ($d['tahun_pembuatan'] ?? '-')) ?></dd></div>
                    <div><dt>Jenis kendaraan</dt><dd><?= e($d['jenis_kendaraan'] ?? '-') ?></dd></div>
                    <div><dt>Berlaku STNK</dt><dd><?= e(tanggal_id($d['tgl_berlaku_stnk'] ?? null)) ?></dd></div>
                    <div><dt>Nomor rangka</dt><dd><?= e($d['nomor_rangka'] ?? '-') ?></dd></div>
                    <div><dt>Nomor mesin</dt><dd><?= e($d['nomor_mesin'] ?? '-') ?></dd></div>
                    <div><dt>Masa pajak</dt><dd><?= e(tanggal_id($d['masa_pajak_mulai'] ?? null)) ?> s.d. <?= e(tanggal_id($d['masa_pajak_akhir'] ?? null)) ?></dd></div>
                    <div><dt>Jatuh tempo</dt><dd><?= e(tanggal_id($t['jatuh_tempo'])) ?> <?= $lewatTempo ? lencana('gagal', 'Lewat jatuh tempo') : '' ?></dd></div>
                </dl>

                <h3 class="bagian">Rincian</h3>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
                <p class="catatan">Opsen PKB 66% dari PKB terutang menjadi pendapatan kabupaten/kota sejak 5 Januari 2025.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                <?php endif; ?>
                <div class="aksi-bawah">
                    <a href="pkb.php" class="btn abu">Kembali</a>
                    <?php if ($bisaBayar): ?>
                        <a href="pkb.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn">Lanjut ke pembayaran</a>
                    <?php endif; ?>
                </div>

<?php elseif ($langkah === 3): ?>
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>Pajak daerah · PKB</small><h2>Bayar sekarang</h2></div>
                </div>
                <p class="petunjuk">Metode pembayaran dipilih sendiri di halaman Midtrans. Pastikan jumlah yang dibayar sama persis dengan total tagihan.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="pkb.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form id="form-bayar-snap" method="post" action="pkb.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>"
                          data-nomor="<?= e($t['nomor_tagihan']) ?>" data-selesai="pkb.php"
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
                            <a href="pkb.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a>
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
                        <li>Pengesahan STNK mengikuti ketentuan Samsat setempat.</li>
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
                    <li>Batas pembayaran tahunan adalah tanggal berakhirnya masa pajak pada STNK.</li>
                    <li>Kendaraan dan nomor polisi bersifat fiktif.</li>
                </ul>
            </aside>
<?php elseif ($langkah === 3): ?>
            <aside class="panel">
                <h2>Ringkasan tagihan</h2>
                <p class="kecil" style="margin-top:0">PKB</p>
                <p class="tebal"><?= e(($d['nomor_polisi'] ?? $t['pengenal']) . ' · masa pajak ' . $t['periode']) ?></p>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
            </aside>
<?php else: ?>
            <?= kotak_aliran('PKB') ?>
<?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>