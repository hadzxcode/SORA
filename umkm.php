<?php
// Pengajuan surat keterangan usaha UMKM, 4 langkah.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login();
$db = db();
$w = wilayah_simulasi();
$konfig = konfig_berkas('UMKM');

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$galat = '';
$defaultData = [
    'jalan'          => '',
    'rt'             => '001',
    'rw'             => '002',
    'no_telpon'      => '',
    'modal'          => '',
    'npwp'           => '',
    'kegiatan_usaha' => '',
];
$defaultData += ['nama' => $saya['nama'], 'nik' => $saya['nik'], 'desa' => $w['nama_desa'], 'kecamatan' => $w['kecamatan']];
if (empty($_SESSION['umkm_draft'])) {
    $_SESSION['umkm_draft'] = $defaultData;
}
if (empty($_SESSION['umkm_upload'])) {
    $_SESSION['umkm_upload'] = [];
}

$_SESSION['umkm_draft'] += $defaultData; // draft lama belum punya kolom baru

if ($langkah === 1 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $d = [];
    foreach ($defaultData as $k => $_) {
        $d[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if (!preg_match('/^\d{16}$/', $d['nik'])) {
        $galat = 'NIK harus 16 angka.';
    } elseif ($d['nama'] === '' || mb_strlen($d['nama']) > 100) {
        $galat = 'Nama wajib diisi (maksimal 100 karakter).';
    } elseif ($d['desa'] === '' || $d['kecamatan'] === '') {
        $galat = 'Desa dan kecamatan wajib diisi.';
    } elseif ($d['jalan'] === '' || $d['no_telpon'] === '' || $d['modal'] === '' || $d['kegiatan_usaha'] === '') {
        $galat = 'Alamat, nomor telepon, modal usaha, dan kegiatan usaha wajib diisi.';
    } elseif (!preg_match('/^\d{1,3}$/', $d['rt']) || !preg_match('/^\d{1,3}$/', $d['rw'])) {
        $galat = 'RT dan RW harus berupa angka 1–3 digit.';
    } elseif (!preg_match('/^[0-9+().\-\s]{8,20}$/', $d['no_telpon'])) {
        $galat = 'Nomor telepon belum benar. Masukkan 8–20 karakter angka.';
    } elseif (!is_numeric($d['modal']) || (float) $d['modal'] <= 0) {
        $galat = 'Modal usaha harus lebih besar dari 0.';
    } elseif ($d['npwp'] !== '' && !preg_match('/^[0-9.\-\s]{10,25}$/', $d['npwp'])) {
        $galat = 'Format NPWP belum benar. Kosongkan jika belum memiliki NPWP.';
    } else {
        $d['rt'] = str_pad($d['rt'], 3, '0', STR_PAD_LEFT);
        $d['rw'] = str_pad($d['rw'], 3, '0', STR_PAD_LEFT);
        $_SESSION['umkm_draft'] = $d;
        header('Location: umkm.php?langkah=2');
        exit;
    }
    $_SESSION['umkm_draft'] = $d;
}

if ($langkah === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!empty($_SESSION['umkm_upload']['ktp']) && !empty($_SESSION['umkm_upload']['bukti_usaha'])) {
        header('Location: umkm.php?langkah=3');
        exit;
    }
    $galat = 'Unggah KTP pemilik dan bukti usaha terlebih dahulu.';
}

if ($langkah === 3) {
    if (empty($_SESSION['umkm_upload']['ktp']) || empty($_SESSION['umkm_upload']['bukti_usaha'])) {
        header('Location: umkm.php?langkah=2');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        if (empty($_POST['setuju'])) {
            $galat = 'Centang pernyataan sebelum mengirim.';
        } else {
            try {
                $db->beginTransaction();
                $idJenis = id_jenis_berkas($db, 'UMKM');
                if (!$idJenis) {
                    throw new RuntimeException('Jenis berkas UMKM belum tersedia di database.');
                }
                $dataForm = $_SESSION['umkm_draft'] + [
                    'nama'      => $saya['nama'],
                    'nik'       => $saya['nik'],
                    'desa'      => $w['nama_desa'],
                    'kecamatan' => $w['kecamatan'],
                    'kabupaten' => $w['kabupaten'],
                    'kewarganegaraan' => 'WNI',
                ];
                $sisip = sisipkan_pengajuan($db, (int) $saya['id'], $idJenis, $dataForm);
                $idPengajuan = $sisip['id'];

                foreach (['ktp', 'bukti_usaha'] as $slot) {
                    $meta = $_SESSION['umkm_upload'][$slot];
                    $fin = pindahkan_berkas($meta, $idPengajuan, $slot);
                    $db->prepare('INSERT INTO pengajuan_lampiran
                                  (id_pengajuan, nama_dokumen, nama_file, path, tipe_file, ukuran)
                                  VALUES (?, ?, ?, ?, ?, ?)')
                       ->execute([$idPengajuan, $slot, $fin['nama_file'], $fin['path'], $fin['tipe_file'], $fin['ukuran']]);
                }
                $db->commit();
                unset($_SESSION['umkm_draft'], $_SESSION['umkm_upload']);
                header('Location: umkm.php?langkah=4&no=' . urlencode($sisip['nomor']));
                exit;
            } catch (Throwable $ex) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $galat = 'Pengajuan gagal dikirim. Coba lagi.';
                error_log('UMKM kirim gagal: ' . $ex->getMessage());
            }
        }
    }
}

$selesai = null;
if ($langkah === 4) {
    $no = (string) ($_GET['no'] ?? '');
    $selesai = ambil_pengajuan($db, $no, (int) $saya['id']);
    if (!$selesai || $selesai['kode_jenis'] !== 'UMKM') {
        header('Location: umkm.php');
        exit;
    }
}

$d = $_SESSION['umkm_draft'] ?? $defaultData;
$namaLangkah = [1 => 'Data Usaha', 2 => 'Dokumen', 3 => 'Tinjau', 4 => 'Selesai'];
$judul = 'Pemberkasan UMKM | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css?v=3'];
$js = $langkah !== 4 ? 'assets/js/berkas.js?v=2' : '';
require __DIR__ . '/includes/header.php';
?>
<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="pemberkasan.php">Pemberkasan</a>/ <a href="umkm.php">UMKM</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Pemberkasan UMKM</h1>
        <p class="sub"><?= e($konfig['deskripsi']) ?></p>

        <ol class="langkah-berkas" aria-label="Tahapan pengajuan">
            <?php foreach ($namaLangkah as $n => $nama): ?>
                <li class="<?= $n < $langkah ? 'selesai' : ($n === $langkah ? 'aktif' : '') ?>">
                    <span><?= $n < $langkah ? ikon('centang') : $n ?></span>
                    <em><?= e($nama) ?></em>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>

        <?php if ($langkah === 1): ?>
            <section class="kartu-berkas">
                <div class="kepala-kartu-berkas">
                    <span class="ikon-judul"><?= ikon('file') ?></span>
                    <div>
                        <h2>Data Pemilik dan Usaha</h2>
                        <p class="sub">Nama dan NIK terisi dari akun Anda dan bisa diubah</p>
                    </div>
                </div>
                <form method="post" action="umkm.php?langkah=1" class="form-berkas">
                    <?= input_csrf() ?>
                    <h3 class="bagian">Informasi usaha</h3>
                    <div class="dua-kolom">
                    <label>Nama Pemilik
                        <input name="nama" maxlength="100" value="<?= e($d['nama']) ?>" required>
                    </label>
                    <label>NIK
                        <input name="nik" inputmode="numeric" maxlength="16" pattern="\d{16}" value="<?= e($d['nik']) ?>" required>
                    </label>
                    </div>
                    <label class="penuh">Kegiatan dan bidang usaha
                        <textarea name="kegiatan_usaha" rows="3" placeholder="Jelaskan nama usaha, produk/jasa, dan kegiatan utamanya" required><?= e($d['kegiatan_usaha']) ?></textarea>
                    </label>
                    <div class="dua-kolom">
                        <label>Modal usaha (Rp)
                            <input type="number" name="modal" min="1" step="1000" value="<?= e($d['modal']) ?>" placeholder="Contoh: 5000000" required>
                        </label>
                        <label>NPWP (opsional)
                            <input type="text" name="npwp" value="<?= e($d['npwp']) ?>" placeholder="Masukkan NPWP jika tersedia">
                        </label>
                    </div>

                    <h3 class="bagian">Alamat dan kontak pemilik</h3>
                    <div class="dua-kolom">
                        <label>Nomor telepon
                            <input type="tel" name="no_telpon" value="<?= e($d['no_telpon']) ?>" placeholder="Contoh: 081234567890" required>
                        </label>
                        <label>RT
                            <input type="text" name="rt" inputmode="numeric" maxlength="3" value="<?= e($d['rt']) ?>" required>
                        </label>
                    </div>
                    <div class="dua-kolom">
                        <label>RW
                            <input type="text" name="rw" inputmode="numeric" maxlength="3" value="<?= e($d['rw']) ?>" required>
                        </label>
                        <label>Desa
                            <input type="text" name="desa" maxlength="100" value="<?= e($d['desa']) ?>" required>
                        </label>
                        <label>Kecamatan
                            <input type="text" name="kecamatan" maxlength="100" value="<?= e($d['kecamatan']) ?>" required>
                        </label>
                    </div>
                    <label class="penuh">Alamat lengkap
                        <textarea name="jalan" rows="3" placeholder="Nama jalan, nomor rumah, dusun/kampung" required><?= e($d['jalan']) ?></textarea>
                    </label>
                    <div class="aksi-form">
                        <a href="pemberkasan.php" class="btn abu">Batal</a>
                        <button type="submit" class="btn">Lanjut ke Dokumen</button>
                    </div>
                </form>
            </section>

        <?php elseif ($langkah === 2): ?>
            <section class="kartu-berkas">
                <div class="kepala-kartu-berkas">
                    <span class="ikon-judul"><?= ikon('file') ?></span>
                    <div><h2>Dokumen Persyaratan</h2><p class="sub">Unggah file yang jelas terbaca, format JPG, PNG, atau PDF; maksimal 40 MB per file.</p></div>
                </div>
                <form method="post" action="umkm.php?langkah=2" id="form-unggah">
                    <?= input_csrf() ?>
                    <div class="grid-unggah">
                        <?php foreach (['ktp' => 'KTP Pemilik', 'bukti_usaha' => 'Bukti Usaha'] as $slot => $labelDok):
                            $sudah = $_SESSION['umkm_upload'][$slot] ?? null; ?>
                            <div class="kotak-unggah">
                                <strong><?= e($labelDok) ?></strong>
                                <div class="dropzone <?= $sudah ? 'terisi' : '' ?>" data-slot="<?= e($slot) ?>" data-label="<?= e($labelDok) ?>" data-ctx="umkm">
                                    <div class="dropzone-isi">
                                        <?php if ($sudah): ?>
                                            <strong><?= e($sudah['nama_asli']) ?></strong>
                                            <span>Berhasil diunggah · <?= e(format_ukuran_file((int) $sudah['ukuran'])) ?></span>
                                        <?php else: ?>
                                            <span class="ikon-plus">+</span>
                                            <strong>Klik atau seret file ke sini</strong>
                                            <span>JPG, PNG, atau PDF · Maksimal 40 MB</span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="<?= e($slot) ?>" accept=".jpg,.jpeg,.png,.pdf" hidden>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="galat-unggah" class="galat" role="alert" hidden></p>
                    <div class="aksi-form">
                        <a href="umkm.php?langkah=1" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Lanjut ke Tinjauan</button>
                    </div>
                </form>
            </section>

        <?php elseif ($langkah === 3): ?>
            <section class="kartu-berkas">
                <div class="kepala-kartu-berkas">
                    <span class="ikon-judul"><?= ikon('file') ?></span>
                    <div><h2>Tinjau Pengajuan</h2><p class="sub">Periksa kembali informasi pemilik dan usaha sebelum dikirim.</p></div>
                </div>
                <div class="tinjau-grid">
                    <div><small>Pemilik usaha</small><strong><?= e($d['nama']) ?></strong></div>
                    <div><small>NIK</small><strong><?= e($d['nik']) ?></strong></div>
                    <div><small>Kegiatan usaha</small><strong><?= e($d['kegiatan_usaha']) ?></strong></div>
                    <div><small>Modal usaha</small><strong><?= e(rupiah($d['modal'])) ?></strong></div>
                    <div><small>NPWP</small><strong><?= e($d['npwp'] !== '' ? $d['npwp'] : 'Tidak dicantumkan') ?></strong></div>
                    <div><small>Nomor telepon</small><strong><?= e($d['no_telpon']) ?></strong></div>
                    <div><small>Alamat</small><strong><?= e($d['jalan']) ?>, RT <?= e($d['rt']) ?>/RW <?= e($d['rw']) ?>, Desa <?= e($d['desa']) ?>, Kecamatan <?= e($d['kecamatan']) ?></strong></div>
                </div>
                <div class="tinjau-dok">
                    <span class="label">Dokumen yang diunggah</span>
                    <ul>
                        <li>KTP Pemilik: <?= e($_SESSION['umkm_upload']['ktp']['nama_asli'] ?? '-') ?></li>
                        <li>Bukti Usaha: <?= e($_SESSION['umkm_upload']['bukti_usaha']['nama_asli'] ?? '-') ?></li>
                    </ul>
                </div>
                <form method="post" action="umkm.php?langkah=3" class="form-berkas">
                    <?= input_csrf() ?>
                    <label class="cek-setuju"><input type="checkbox" name="setuju" value="1" required> <span>Saya menyatakan data yang diisi benar dan dokumen yang dilampirkan sesuai.</span></label>
                    <div class="aksi-form">
                        <a href="umkm.php?langkah=2" class="btn abu">Kembali</a>
                        <button type="submit" class="btn">Kirim Pengajuan</button>
                    </div>
                </form>
            </section>

        <?php elseif ($langkah === 4 && $selesai): ?>
            <section class="kartu-berkas sukses-berkas">
                <div class="ikon-sukses"><?= ikon('centang') ?></div>
                <h2>Pengajuan berhasil dikirim</h2>
                <p>Admin akan memeriksa data dan dokumen usaha Anda. Status dapat dipantau melalui nomor pengajuan.</p>
                <div class="ringkasan-sukses">
                    <div><small>Nomor pengajuan</small><strong><?= e($selesai['nomor_pengajuan']) ?></strong></div>
                    <div><small>Tanggal pengajuan</small><strong><?= e(tanggal_id($selesai['tanggal_pengajuan'])) ?></strong></div>
                    <div><small>Jenis berkas</small><strong><?= e($selesai['nama_berkas']) ?></strong></div>
                    <div><small>Status</small><span class="lencana <?= e(kelas_status_berkas($selesai['status'])) ?>"><?= e(STATUS_BERKAS[$selesai['status']]) ?></span></div>
                </div>
                <div class="aksi-form tengah">
                    <a href="status_berkas.php?no=<?= urlencode($selesai['nomor_pengajuan']) ?>" class="btn">Lihat Status Pengajuan</a>
                    <a href="pemberkasan.php" class="btn abu">Kembali ke Pemberkasan</a>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>