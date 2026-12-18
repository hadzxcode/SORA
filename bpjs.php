<?php
// Pembayaran iuran BPJS Kesehatan, 4 langkah: 1 Cek Tagihan, 2 Rincian Iuran, 3 Pembayaran, 4 Selesai
// Aturan pemilik: hanya pemilik tagihan yang dapat mencari, melihat, dan membayar.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

// [judul, keterangan, label isian, contoh isian, jumlah digit]
const CARI_BPJS = [
    'kartu' => ['Nomor kartu peserta', '13 digit pada kartu BPJS Kesehatan', 'Nomor kartu peserta', 'Contoh: 0001234567890', 13],
    'nik'   => ['NIK', 'Nomor Induk Kependudukan pada KTP', 'NIK', 'Contoh: 3319020202950002', 16],
];

$saya = wajib_login();
$db = db();

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$nomor = (string) ($_GET['t'] ?? '');
$galat = '';
$isi = ['cari' => 'kartu', 'nomor' => ''];
$t = null;
$bayar = null;

// ---- Langkah 1: cari lewat nomor kartu atau NIK, hanya di antara tagihan milik sendiri
if ($langkah === 1 && isset($_GET['nomor'])) {
    $isi['cari'] = isset(CARI_BPJS[$_GET['cari'] ?? '']) ? $_GET['cari'] : 'kartu';
    $isi['nomor'] = trim((string) $_GET['nomor']);
    $angka = preg_replace('/\D/', '', $isi['nomor']);
    $digit = CARI_BPJS[$isi['cari']][4];

    if (strlen($angka) !== $digit) {
        $galat = CARI_BPJS[$isi['cari']][2] . ' harus ' . $digit . ' digit angka.';
    } else {
        $kondisi = $isi['cari'] === 'kartu' ? 't.pengenal = ?' : "JSON_UNQUOTE(JSON_EXTRACT(t.data_rinci, '$.nik_peserta')) = ?";
        // tunggakan paling lama didahulukan; bila semuanya sudah lunas, tampilkan yang terbaru
        $st = $db->prepare("SELECT t.nomor_tagihan FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE m.kode_modul = 'BPJS' AND $kondisi AND t.id_pengguna = ? AND t.status <> 'dibatalkan'
                            ORDER BY (t.status = 'belum_bayar') DESC,
                                     IF(t.status = 'belum_bayar', t.jatuh_tempo, NULL) ASC,
                                     t.jatuh_tempo DESC
                            LIMIT 1");
        $st->execute([$angka, $saya['id']]);
        $ketemu = $st->fetchColumn();
        if ($ketemu) {
            header('Location: bpjs.php?langkah=2&t=' . urlencode($ketemu));
            exit;
        }
        // pesan sama untuk "tidak ada" dan "milik orang lain": tidak membocorkan keberadaan data (MB-UM-02)
        $galat = 'Data peserta dan iuran tidak ditemukan.';
    }
}

// ---- Langkah 2 dan 3 butuh tagihan BPJS milik pengguna yang login
if ($langkah === 2 || $langkah === 3) {
    $t = ambil_tagihan($db, $nomor);
    if (!$t || $t['kode_modul'] !== 'BPJS' || !boleh_akses($t, $saya['id'])) {
        header('Location: bpjs.php');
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
        header('Location: bpjs.php');
        exit;
    }
    $t = ambil_tagihan($db, $bayar['nomor_tagihan']);
    if ($t['kode_modul'] !== 'BPJS') {
        header('Location: bpjs.php');
        exit;
    }
}

$d = $t['rinci'] ?? [];
$bisaBayar = $t && in_array($t['status'], ['belum_bayar', 'menunggu'], true);
$lewatTempo = $bisaBayar && $t['jatuh_tempo'] < date('Y-m-d');
$anggota = $d['anggota'] ?? [];
$noKartu = $d['no_kartu'] ?? ($t['pengenal'] ?? '');
$kelas = (string) ($d['kelas_rawat'] ?? '-');
if (ctype_digit($kelas)) {
    $kelas = 'Kelas ' . $kelas;
}
$namaLangkah = [1 => 'Cek Tagihan', 2 => 'Rincian Iuran', 3 => 'Pembayaran', 4 => 'Selesai'];

$judul = 'Iuran BPJS Kesehatan | SORA';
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
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="bpjs.php">Iuran BPJS Kesehatan</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Iuran BPJS Kesehatan</h1>
        <p class="sub">Bayar iuran bulanan BPJS Kesehatan untuk Anda dan anggota keluarga dalam satu kartu.</p>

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
                    <?= ikon('hati') ?>
                    <div><small>BPJS · Iuran BPJS Kesehatan</small><h2>Cek iuran BPJS Kesehatan</h2></div>
                </div>
                <p class="petunjuk">Masukkan nomor kartu peserta atau NIK. Iuran dihitung untuk seluruh anggota keluarga dalam satu kartu.</p>

                <form method="get" action="bpjs.php">
                    <h3 class="bagian" style="margin-top:0">Cari dengan</h3>
                    <div class="metode" style="margin-top:12px">
                        <?php foreach (CARI_BPJS as $kode => [$nama, $ket, $label, $contoh]): ?>
                            <label class="opsi">
                                <input type="radio" name="cari" value="<?= e($kode) ?>" data-label="<?= e($label) ?>" data-contoh="<?= e($contoh) ?>" <?= $isi['cari'] === $kode ? 'checked' : '' ?>>
                                <span><strong><?= e($nama) ?></strong><small><?= e($ket) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="isian" style="margin-top:24px">
                        <label style="flex-basis:100%"><span id="teks-nomor"><?= e(CARI_BPJS[$isi['cari']][2]) ?></span>
                            <input id="isi-nomor" name="nomor" placeholder="<?= e(CARI_BPJS[$isi['cari']][3]) ?>" maxlength="20" inputmode="numeric" value="<?= e($isi['nomor']) ?>" autocomplete="off" required>
                        </label>
                    </div>
                    <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                    <div class="aksi-bawah">
                        <a href="tagihan.php" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Cek iuran</button>
                    </div>
                </form>

<?php elseif ($langkah === 2): ?>
                <div class="judul-kartu">
                    <?= ikon('hati') ?>
                    <div><small>BPJS · Iuran BPJS Kesehatan</small><h2>Rincian iuran</h2></div>
                </div>
                <p class="petunjuk">Periksa data peserta sebelum membayar.</p>

                <dl class="data">
                    <div><dt>Nomor kartu</dt><dd><?= e($noKartu) ?></dd></div>
                    <div><dt>Kelas rawat</dt><dd><?= e($kelas) ?></dd></div>
                    <div><dt>Periode iuran</dt><dd><?= e($t['periode']) ?></dd></div>
                    <div><dt>Jatuh tempo</dt><dd><?= e(tanggal_id($t['jatuh_tempo'])) ?> <?= $lewatTempo ? lencana('gagal', 'Lewat jatuh tempo') : '' ?></dd></div>
                </dl>

                <?php if ($anggota): ?>
                    <h3 class="bagian">Anggota keluarga (<?= count($anggota) ?> orang)</h3>
                    <ul class="anggota">
                        <?php foreach ($anggota as $a): ?>
                            <li><span><strong><?= e($a['nama']) ?></strong> <small>· <?= e($a['hubungan']) ?></small></span><span><?= e(rupiah($a['iuran'])) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <h3 class="bagian">Rincian</h3>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                <?php endif; ?>
                <div class="aksi-bawah">
                    <a href="bpjs.php" class="btn abu">Kembali</a>
                    <?php if ($bisaBayar): ?>
                        <a href="bpjs.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn">Lanjut ke pembayaran</a>
                    <?php endif; ?>
                </div>

<?php elseif ($langkah === 3): ?>
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>BPJS · Iuran BPJS Kesehatan</small><h2>Bayar sekarang</h2></div>
                </div>
                <p class="petunjuk">Metode pembayaran dipilih sendiri di halaman Midtrans. Pastikan jumlah yang dibayar sama persis dengan total tagihan.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="bpjs.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form id="form-bayar-snap" method="post" action="bpjs.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>"
                          data-nomor="<?= e($t['nomor_tagihan']) ?>" data-selesai="bpjs.php"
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
                            <a href="bpjs.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a>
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
                        <li>Status iuran diperbarui oleh BPJS Kesehatan (simulasi).</li>
                        <li>Simpan bukti bayar. Bukti juga tersedia di Riwayat transaksi.</li>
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
                    <li>Data peserta dan nomor kartu bersifat fiktif.</li>
                    <li>Bayar sebelum tanggal jatuh tempo setiap bulan agar kepesertaan tetap aktif.</li>
                </ul>
            </aside>
<?php elseif ($langkah === 3): ?>
            <aside class="panel">
                <h2>Ringkasan tagihan</h2>
                <p class="kecil" style="margin-top:0">Iuran BPJS Kesehatan</p>
                <p class="tebal">Kartu <?= e($noKartu . ' · ' . $t['periode']) ?></p>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
            </aside>
<?php else: ?>
            <?= kotak_aliran('BPJS') ?>
<?php endif; ?>
        </div>
    </div>
</main>

<?php if ($langkah === 1): ?>
<script>
// Ganti label dan contoh isian sesuai pilihan "Cari dengan"
document.querySelectorAll('input[name=cari]').forEach(r => r.addEventListener('change', () => {
    document.getElementById('teks-nomor').textContent = r.dataset.label;
    document.getElementById('isi-nomor').placeholder = r.dataset.contoh;
}));
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>