<?php
// Pembayaran Pajak Reklame, 4 langkah: 1 Cek Tagihan, 2 Rincian Pajak, 3 Pembayaran, 4 Selesai
// Aturan pemilik: hanya pemilik tagihan yang dapat mencari, melihat, dan membayar.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$nomor = (string) ($_GET['t'] ?? '');
$galat = '';
$isi = ['izin' => ''];
$t = null;
$bayar = null;

// ---- Langkah 1: cari lewat nomor izin, hanya di antara tagihan milik sendiri
if ($langkah === 1 && isset($_GET['izin'])) {
    $isi['izin'] = strtoupper(preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $_GET['izin']))));

    if (strlen($isi['izin']) < 4 || strlen($isi['izin']) > 30) {
        $galat = 'Nomor izin belum benar. Periksa kembali nomor pada surat izin reklame.';
    } else {
        $st = $db->prepare("SELECT t.nomor_tagihan FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE m.kode_modul = 'PAJAK_REKLAME' AND t.pengenal = ? AND t.id_pengguna = ? AND t.status <> 'dibatalkan'
                            ORDER BY (t.status = 'belum_bayar') DESC, t.jatuh_tempo DESC LIMIT 1");
        $st->execute([$isi['izin'], $saya['id']]);
        $ketemu = $st->fetchColumn();
        if ($ketemu) {
            header('Location: pajak_reklame.php?langkah=2&t=' . urlencode($ketemu));
            exit;
        }
        // pesan sama untuk semua kegagalan, tidak membuka data lain (MB-UM-02)
        $galat = 'Data izin reklame dengan nomor tersebut tidak ditemukan.';
    }
}

// ---- Langkah 2 dan 3 butuh tagihan Pajak Reklame yang valid
if ($langkah === 2 || $langkah === 3) {
    $t = ambil_tagihan($db, $nomor);
    if (!$t || $t['kode_modul'] !== 'PAJAK_REKLAME' || !boleh_akses($t, $saya['id'])) {
        header('Location: pajak_reklame.php');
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
        header('Location: pajak_reklame.php');
        exit;
    }
    $t = ambil_tagihan($db, $bayar['nomor_tagihan']);
    if ($t['kode_modul'] !== 'PAJAK_REKLAME') {
        header('Location: pajak_reklame.php');
        exit;
    }
}

$d = $t['rinci'] ?? [];
$bisaBayar = $t && in_array($t['status'], ['belum_bayar', 'menunggu'], true);
$lewatTempo = $bisaBayar && $t['jatuh_tempo'] < date('Y-m-d');
$namaLangkah = [1 => 'Cek Tagihan', 2 => 'Rincian Pajak', 3 => 'Pembayaran', 4 => 'Selesai'];

$judul = 'Pajak Reklame | SORA';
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
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="pajak_reklame.php">Pajak Reklame</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Pajak Reklame</h1>
        <p class="sub">Bayar pajak reklame untuk setiap media reklame yang Anda pasang. Bayar sebelum masa izin berakhir.</p>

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
                    <?= ikon('file') ?>
                    <div><small>Pajak daerah · Pajak Reklame</small><h2>Cek pajak reklame</h2></div>
                </div>
                <p class="petunjuk">Masukkan nomor izin reklame sesuai surat izin yang Anda terima.</p>

                <form method="get" action="pajak_reklame.php">
                    <div class="isian">
                        <label style="flex-basis:100%">Nomor izin reklame
                            <input name="izin" placeholder="Contoh: RKL-2026-0001" maxlength="30" value="<?= e($isi['izin']) ?>" autocomplete="off" required>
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
                    <?= ikon('file') ?>
                    <div><small>Pajak daerah · Pajak Reklame</small><h2>Rincian pajak reklame</h2></div>
                </div>
                <p class="petunjuk">Periksa data reklame sebelum membayar.</p>

                <dl class="data">
                    <div><dt>Nomor izin</dt><dd><?= e($d['nomor_izin'] ?? $t['pengenal']) ?></dd></div>
                    <div><dt>Nama pemilik</dt><dd><?= e($d['nama_pemilik'] ?? '-') ?></dd></div>
                    <div><dt>Jenis reklame</dt><dd><?= e($d['jenis_reklame'] ?? '-') ?></dd></div>
                    <div><dt>Lokasi</dt><dd><?= e($d['lokasi'] ?? '-') ?></dd></div>
                    <div><dt>Ukuran</dt><dd><?= e($d['ukuran'] ?? '-') ?></dd></div>
                    <div><dt>Masa berlaku</dt><dd><?= e(tanggal_id($d['masa_berlaku_mulai'] ?? null)) ?> s.d. <?= e(tanggal_id($d['masa_berlaku_akhir'] ?? null)) ?></dd></div>
                    <div><dt>Jatuh tempo</dt><dd><?= e(tanggal_id($t['jatuh_tempo'])) ?> <?= $lewatTempo ? lencana('gagal', 'Lewat jatuh tempo') : '' ?></dd></div>
                </dl>

                <h3 class="bagian">Rincian</h3>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
                <p class="catatan">Tarif pajak reklame dihitung dari nilai sewa reklame dan ditetapkan oleh peraturan daerah setempat.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                <?php endif; ?>
                <div class="aksi-bawah">
                    <a href="pajak_reklame.php" class="btn abu">Kembali</a>
                    <?php if ($bisaBayar): ?>
                        <a href="pajak_reklame.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn">Lanjut ke pembayaran</a>
                    <?php endif; ?>
                </div>

<?php elseif ($langkah === 3): ?>
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>Pajak daerah · Pajak Reklame</small><h2>Bayar sekarang</h2></div>
                </div>
                <p class="petunjuk">Metode pembayaran dipilih sendiri di halaman Midtrans. Pastikan jumlah yang dibayar sama persis dengan total tagihan.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="pajak_reklame.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form id="form-bayar-snap" method="post" action="pajak_reklame.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>"
                          data-nomor="<?= e($t['nomor_tagihan']) ?>" data-selesai="pajak_reklame.php"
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
                            <a href="pajak_reklame.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a>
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
                        <li>Izin reklame dapat diperpanjang setelah masa berlakunya berakhir.</li>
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
                    <li>Pajak reklame dihitung dari nilai sewa media reklame.</li>
                    <li>Data izin dan reklame bersifat fiktif.</li>
                </ul>
            </aside>
<?php elseif ($langkah === 3): ?>
            <aside class="panel">
                <h2>Ringkasan tagihan</h2>
                <p class="kecil" style="margin-top:0">Pajak Reklame</p>
                <p class="tebal">Izin <?= e(($d['nomor_izin'] ?? $t['pengenal']) . ' · ' . $t['periode']) ?></p>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
            </aside>
<?php else: ?>
            <?= kotak_aliran('PAJAK_REKLAME') ?>
<?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>