<?php
// Pembayaran denda e-Tilang, 4 langkah: 1 Cek Tilang, 2 Barang Bukti, 3 Pembayaran, 4 Selesai
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

// [judul, keterangan, label isian, contoh isian]
const JENIS_TILANG = [
    'di_tempat' => ['Tilang di tempat', 'Nomor register pada blangko tilang', 'Nomor register tilang', 'Contoh: TLG-2026-0001'],
    'etle'      => ['Tilang elektronik (ETLE)', 'Kode referensi pada surat konfirmasi', 'Kode referensi ETLE', 'Contoh: ETLE-2026-0002'],
];

$saya = wajib_login();
$db = db();

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$nomor = (string) ($_GET['t'] ?? '');
$galat = '';
$isi = ['jenis' => 'di_tempat', 'nomor' => ''];
$t = null;
$bayar = null;

// ---- Langkah 1: cari tilang lewat nomor register / kode referensi (ET-01, ET-02)
if ($langkah === 1 && isset($_GET['nomor'])) {
    $isi['jenis'] = isset(JENIS_TILANG[$_GET['jenis'] ?? '']) ? $_GET['jenis'] : 'di_tempat';
    $isi['nomor'] = trim((string) $_GET['nomor']);
    $pengenal = preg_replace('/[^A-Z0-9]/', '', strtoupper($isi['nomor']));

    if (strlen($pengenal) < 6 || strlen($pengenal) > 30) {
        $galat = 'Nomor tilang belum benar. Periksa kembali nomor pada blangko atau surat konfirmasi.';
    } else {
        $st = $db->prepare("SELECT t.nomor_tagihan FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE m.kode_modul = 'ETILANG' AND t.pengenal = ? AND t.id_pengguna = ? AND t.status <> 'dibatalkan'
                              AND JSON_UNQUOTE(JSON_EXTRACT(t.data_rinci, '$.jenis_tilang')) = ? LIMIT 1");
       $st->execute([$pengenal, $saya['id'], $isi['jenis']]);
        $ketemu = $st->fetchColumn();
        if ($ketemu) {
            header('Location: etilang.php?langkah=2&t=' . urlencode($ketemu));
            exit;
        }
        // pesan sama untuk semua kegagalan, tidak membuka data lain (MB-UM-02)
        $galat = 'Data tilang dengan nomor tersebut tidak ditemukan.';
    }
}

// ---- Langkah 2 dan 3 butuh tagihan e-Tilang yang valid
if ($langkah === 2 || $langkah === 3) {
    $t = ambil_tagihan($db, $nomor);
    if (!$t || $t['kode_modul'] !== 'ETILANG' || !boleh_akses($t, $saya['id'])) {
        header('Location: etilang.php');
        exit;
    }
}

$bisaBayar = $t && in_array($t['status'], ['belum_bayar', 'menunggu'], true);

// ---- Langkah 2 (POST): simpan pilihan pengambilan barang bukti ke data rinci tagihan
if ($langkah === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $tgl = (string) ($_POST['tanggal'] ?? '');
    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $tgl);

    if (!$bisaBayar) {
        $galat = 'Tagihan ini tidak dapat dibayar lagi.';
    } elseif (($_POST['cara'] ?? '') === 'pos') {
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        if ($alamat === '' || mb_strlen($alamat) > 255) {
            $galat = 'Isi alamat pengiriman (maksimal 255 karakter).';
        } else {
            $rinci = $t['rinci'];
            $rinci['pengambilan'] = ['cara' => 'pos', 'alamat' => $alamat];
        }
    } elseif (($_POST['cara'] ?? '') !== 'di_kejaksaan') {
        $galat = 'Pilih cara mengambil barang bukti.';
    } elseif (!$tanggal || $tanggal->format('Y-m-d') !== $tgl) {
        $galat = 'Pilih tanggal pengambilan.';
    } elseif ($tgl < date('Y-m-d') || $tgl > date('Y-m-d', strtotime('+30 days'))) {
        $galat = 'Tanggal pengambilan harus antara hari ini dan 30 hari ke depan.';
    } elseif ((int) $tanggal->format('N') >= 6) {
        $galat = 'Kejaksaan tidak melayani pada hari Sabtu dan Minggu.';
    } else {
        $rinci = $t['rinci'];
        $kejaksaan = mb_substr(trim((string) ($_POST['kejaksaan'] ?? '')), 0, 100);
        if ($kejaksaan === '') {
            $galat = 'Isi nama kejaksaan negeri.';
        } else {
            $rinci['pengambilan'] = ['cara' => 'di_kejaksaan', 'tanggal' => $tgl, 'kejaksaan' => $kejaksaan];
        }
    }

    if ($galat === '') {
        $db->prepare("UPDATE tagihan SET data_rinci = ? WHERE id_tagihan = ? AND status = 'belum_bayar'")
           ->execute([json_encode($rinci, JSON_UNESCAPED_UNICODE), $t['id_tagihan']]);
        header('Location: etilang.php?langkah=3&t=' . urlencode($t['nomor_tagihan']));
        exit;
    }
}

// ---- Langkah 3: pembayaran butuh pilihan pengambilan dari langkah 2
if ($langkah === 3 && $bisaBayar && empty($t['rinci']['pengambilan'])) {
    header('Location: etilang.php?langkah=2&t=' . urlencode($t['nomor_tagihan']));
    exit;
}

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
        header('Location: etilang.php');
        exit;
    }
    $t = ambil_tagihan($db, $bayar['nomor_tagihan']);
    if ($t['kode_modul'] !== 'ETILANG') {
        header('Location: etilang.php');
        exit;
    }
}

$d = $t['rinci'] ?? [];
$lewatTempo = $bisaBayar && $t['jatuh_tempo'] < date('Y-m-d');
$namaLangkah = [1 => 'Cek Tilang', 2 => 'Barang Bukti', 3 => 'Pembayaran', 4 => 'Selesai'];
$tglAmbil = $_POST['tanggal'] ?? ($d['pengambilan']['tanggal'] ?? '');

$judul = 'Denda E-Tilang | SORA';
$css = 'assets/css/tagihan.css?v=2';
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
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <a href="etilang.php">Denda E-Tilang</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Denda E-Tilang</h1>
        <p class="sub">Bayar denda tilang dengan nomor register, lalu atur pengambilan barang bukti.</p>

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
                    <?= ikon('perisai') ?>
                    <div><small>E-Tilang · Denda e-Tilang</small><h2>Cek denda tilang</h2></div>
                </div>
                <p class="petunjuk">Masukkan nomor register dari blangko tilang, atau kode referensi dari surat konfirmasi tilang elektronik (ETLE).</p>

                <form method="get" action="etilang.php">
                    <h3 class="bagian" style="margin-top:0">Jenis tilang</h3>
                    <div class="metode" style="margin-top:12px">
                        <?php foreach (JENIS_TILANG as $kode => [$nama, $ket, $label, $contoh]): ?>
                            <label class="opsi">
                                <input type="radio" name="jenis" value="<?= e($kode) ?>" data-label="<?= e($label) ?>" data-contoh="<?= e($contoh) ?>" <?= $isi['jenis'] === $kode ? 'checked' : '' ?>>
                                <span><strong><?= e($nama) ?></strong><small><?= e($ket) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="isian" style="margin-top:24px">
                        <label style="flex-basis:100%"><span id="teks-nomor"><?= e(JENIS_TILANG[$isi['jenis']][2]) ?></span>
                            <input id="isi-nomor" name="nomor" placeholder="<?= e(JENIS_TILANG[$isi['jenis']][3]) ?>" maxlength="40" value="<?= e($isi['nomor']) ?>" autocomplete="off" required>
                        </label>
                    </div>
                    <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                    <div class="aksi-bawah">
                        <a href="tagihan.php" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Cek denda</button>
                    </div>
                </form>

<?php elseif ($langkah === 2): ?>
                <div class="judul-kartu">
                    <?= ikon('perisai') ?>
                    <div><small>E-Tilang · Denda e-Tilang</small><h2>Rincian dan barang bukti</h2></div>
                </div>
                <p class="petunjuk">Periksa pelanggaran, lalu pilih cara mengambil barang bukti yang disita.</p>

                <dl class="data">
                    <div><dt>Nomor register</dt><dd><?= e($d['nomor_tilang'] ?? $t['pengenal']) ?></dd></div>
                    <div><dt>Nama pelanggar</dt><dd><?= e($d['nama_pelanggar'] ?? '-') ?></dd></div>
                    <div><dt>Pelanggaran</dt><dd><?= e($d['jenis_pelanggaran'] ?? '-') ?></dd></div>
                    <div><dt>Nomor polisi</dt><dd><?= e($d['nomor_polisi'] ?? '-') ?></dd></div>
                    <div><dt>Pasal</dt><dd><?= e($d['pasal'] ?? '-') ?></dd></div>
                    <div><dt>Tanggal</dt><dd><?= e(tanggal_id($d['tanggal_pelanggaran'] ?? null)) ?></dd></div>
                    <div><dt>Lokasi</dt><dd><?= e($d['lokasi_kejadian'] ?? '-') ?></dd></div>
                    <div><dt>Barang bukti disita</dt><dd><?= e($d['barang_bukti'] ?? '-') ?></dd></div>
                    <div><dt>Batas pembayaran</dt><dd><?= e(tanggal_id($t['jatuh_tempo'])) ?> <?= $lewatTempo ? lencana('gagal', 'Lewat batas') : '' ?></dd></div>
                </dl>

                <h3 class="bagian">Rincian</h3>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="etilang.php" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form method="post" action="etilang.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>">
                        <?= input_csrf() ?>
                        <h3 class="bagian">Cara mengambil barang bukti</h3>
                        <div class="metode" style="margin-top:12px">
                            <label class="opsi">
                                <input type="radio" name="cara" value="di_kejaksaan" checked>
                                <span><strong>Ambil di kejaksaan</strong><small>Pilih tanggal pengambilan</small></span>
                            </label>
                            <label class="opsi">
                                <input type="radio" name="cara" value="pos" <?= ($_POST['cara'] ?? $d['pengambilan']['cara'] ?? '') === 'pos' ? 'checked' : '' ?>>
                                <span><strong>Dikirim lewat pos</strong><small>Isi alamat pengiriman</small></span>
                            </label>
                        </div>
                        <div class="isian" style="margin-top:24px">
                            <label>Tanggal pengambilan
                                <input type="date" name="tanggal" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" value="<?= e($tglAmbil) ?>" required>
                            </label>
                            <label>Kejaksaan negeri
                                <input name="kejaksaan" maxlength="100" value="<?= e($_POST['kejaksaan'] ?? $d['pengambilan']['kejaksaan'] ?? $d['kejaksaan_negeri'] ?? '') ?>" required>
                            </label>
                        </div>
                        <div class="isian" id="isian-pos" style="margin-top:24px">
                            <label>Alamat pengiriman
                                <textarea name="alamat" rows="3" maxlength="255"><?= e($_POST['alamat'] ?? $d['pengambilan']['alamat'] ?? '') ?></textarea>
                            </label>
                        </div>
                        <script>
                        (() => {
                            const f = document.currentScript.closest('form');
                            const pos = document.getElementById('isian-pos');
                            const ambil = pos.previousElementSibling;
                            const atur = () => {
                                const p = f.elements.cara.value === 'pos';
                                pos.hidden = f.elements.alamat.disabled = !p;
                                ambil.hidden = f.elements.tanggal.disabled = f.elements.kejaksaan.disabled = p;
                                f.elements.alamat.required = p;
                            };
                            f.addEventListener('change', atur);
                            atur();
                        })();
                        </script>
                        <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                        <div class="aksi-bawah">
                            <a href="etilang.php" class="btn abu">Kembali</a>
                            <button type="submit" class="btn">Lanjut ke pembayaran</button>
                        </div>
                    </form>
                <?php endif; ?>

<?php elseif ($langkah === 3): ?>
                <div class="judul-kartu">
                    <?= ikon('struk') ?>
                    <div><small>E-Tilang · Denda e-Tilang</small><h2>Bayar sekarang</h2></div>
                </div>
                <p class="petunjuk">Metode pembayaran dipilih sendiri di halaman Midtrans. Pastikan jumlah yang dibayar sama persis dengan total denda.</p>

                <?php if (!$bisaBayar): ?>
                    <p class="info" role="status">Status tagihan: <strong><?= e(STATUS_TAGIHAN[$t['status']]) ?></strong>. Tagihan ini tidak dapat dibayar lagi.</p>
                    <div class="aksi-bawah"><a href="etilang.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a></div>
                <?php else: ?>
                    <form id="form-bayar-snap" method="post" action="etilang.php?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>"
                          data-nomor="<?= e($t['nomor_tagihan']) ?>" data-selesai="etilang.php"
                          data-kode="<?= e($checkout['kode'] ?? '') ?>" data-token="<?= e($checkout['token'] ?? '') ?>">
                        <?= input_csrf() ?>
                        <dl class="data">
                            <div><dt>Kode transaksi</dt><dd><?= e($checkout['kode'] ?? '-') ?></dd></div>
                            <div><dt>Status</dt><dd><?= $checkout ? lencana('pending', 'Menunggu pembayaran') : lencana('gagal', 'Belum siap') ?></dd></div>
                            <div><dt>Total pembayaran</dt><dd><?= e(rupiah($t['total_tagihan'])) ?></dd></div>
                        </dl>
                        <p class="kotak-abu" style="font-size:13px">Jumlah yang dibayar harus sama persis dengan total denda. Popup Midtrans akan terbuka setelah tombol ditekan.</p>
                        <?php if ($checkout): ?>
                            <p style="margin-top:10px"><a href="midtrans/checkout.php?k=<?= urlencode($checkout['kode']) ?>" class="tautan">Lihat detail transaksi atau batalkan</a></p>
                        <?php endif; ?>
                        <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                        <p id="galat-snap" class="galat" role="alert" hidden></p>
                        <div class="aksi-bawah">
                            <a href="etilang.php?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>" class="btn abu">Kembali</a>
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
                        <?php if (($d['pengambilan']['cara'] ?? '') === 'pos'): ?>
                        <li>Barang bukti dikirim lewat pos ke: <?= e($d['pengambilan']['alamat']) ?>.</li>
                        <?php else: ?>
                        <li>Tunjukkan bukti bayar saat mengambil barang bukti di kejaksaan<?= !empty($d['pengambilan']['tanggal']) ? ' (' . e($d['pengambilan']['kejaksaan']) . ') pada ' . e(tanggal_id($d['pengambilan']['tanggal'])) : ' pada tanggal yang dipilih' ?>.</li>
                        <?php endif; ?>
                        <li>Jika putusan denda lebih kecil dari yang dibayar, sisa titipan dapat diambil sebelum batas waktunya.</li>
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
                    <li>Untuk tilang elektronik, batas pembayaran 15 hari dari tanggal pelanggaran.</li>
                    <li>Nomor tilang dan pelanggaran bersifat fiktif.</li>
                </ul>
            </aside>
<?php elseif ($langkah === 3): ?>
            <aside class="panel">
                <h2>Ringkasan tagihan</h2>
                <p class="kecil" style="margin-top:0">Denda E-Tilang</p>
                <p class="tebal">No. <?= e($d['nomor_tilang'] ?? $t['pengenal']) ?></p>
                <?= rincian($t['komponen'], $t['total_tagihan']) ?>
            </aside>
<?php else: ?>
            <?= kotak_aliran('ETILANG') ?>
<?php endif; ?>
        </div>
    </div>
</main>

<?php if ($langkah === 1): ?>
<script>
// Ganti label dan contoh isian sesuai jenis tilang yang dipilih
document.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', () => {
    document.getElementById('teks-nomor').textContent = r.dataset.label;
    document.getElementById('isi-nomor').placeholder = r.dataset.contoh;
}));
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>