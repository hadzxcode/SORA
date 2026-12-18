<?php
// Pengajuan Surat Pengantar Nikah, 4 langkah.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login();
$db = db();
$w = wilayah_simulasi();
$konfig = konfig_berkas('PENGANTAR_NIKAH');

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$galat = '';

$defaultData = [
    'nama_calon_pengantin' => $saya['nama'],
    'nik_calon_pengantin'  => $saya['nik'],
    'tempat_lahir'         => '',
    'tanggal_lahir'        => '',
    'jenis_kelamin'        => '',
    'agama'                => '',
    'pekerjaan'            => '',
    'no_kk'                => '',
    'status_perkawinan'    => '',
    'kewarganegaraan'      => 'WNI',
    'alamat_lengkap'       => '',
    'nama_ayah'            => '',
    'nik_ayah'             => '',
    'nama_ibu'             => '',
    'nik_ibu'              => '',
    'alamat_orang_tua'     => '',
    'nama_calon_pasangan'  => '',
    'nik_calon_pasangan'   => '',
    'tempat_pernikahan'    => '',
    'nama_kua'             => '',
    'tanggal_pernikahan'   => '',
];
if (empty($_SESSION['nikah_draft'])) {
    $_SESSION['nikah_draft'] = $defaultData;
}
if (empty($_SESSION['nikah_upload'])) {
    $_SESSION['nikah_upload'] = [];
}

if ($langkah === 1 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $d = [];
    foreach ($defaultData as $k => $_) {
        $d[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if ($d['nama_calon_pengantin'] === '' || $d['tempat_lahir'] === '' || $d['pekerjaan'] === ''
        || $d['alamat_lengkap'] === '' || $d['nama_ayah'] === '' || $d['nama_ibu'] === ''
        || $d['alamat_orang_tua'] === '' || $d['nama_calon_pasangan'] === ''
        || $d['tempat_pernikahan'] === '' || $d['nama_kua'] === '') {
        $galat = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^\d{16}$/', $d['nik_calon_pengantin'])) {
        $galat = 'NIK calon pengantin harus 16 angka.';
    } elseif (!DateTimeImmutable::createFromFormat('!Y-m-d', $d['tanggal_lahir']) || $d['tanggal_lahir'] > date('Y-m-d')) {
        $galat = 'Tanggal lahir belum benar.';
    } elseif (!in_array($d['jenis_kelamin'], daftar_jenis_kelamin(), true)) {
        $galat = 'Pilih jenis kelamin.';
    } elseif (!in_array($d['agama'], daftar_agama(), true)) {
        $galat = 'Pilih agama.';
    } elseif (!preg_match('/^\d{16}$/', $d['no_kk'])) {
        $galat = 'Nomor KK harus 16 angka.';
    } elseif (!in_array($d['status_perkawinan'], daftar_status_kawin(), true)) {
        $galat = 'Pilih status perkawinan.';
    } elseif (!preg_match('/^\d{16}$/', $d['nik_ayah']) || !preg_match('/^\d{16}$/', $d['nik_ibu']) || !preg_match('/^\d{16}$/', $d['nik_calon_pasangan'])) {
        $galat = 'NIK ayah, ibu, dan calon pasangan harus 16 angka.';
    } elseif (!DateTimeImmutable::createFromFormat('!Y-m-d', $d['tanggal_pernikahan'])) {
        $galat = 'Tanggal rencana pernikahan belum benar.';
    } else {
        $_SESSION['nikah_draft'] = $d;
        header('Location: nikah.php?langkah=2');
        exit;
    }
    $_SESSION['nikah_draft'] = $d;
}

if ($langkah === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!empty($_SESSION['nikah_upload']['ktp']) && !empty($_SESSION['nikah_upload']['kk'])) {
        header('Location: nikah.php?langkah=3');
        exit;
    }
    $galat = 'Unggah KTP dan KK terlebih dahulu.';
}

if ($langkah === 3) {
    if (empty($_SESSION['nikah_upload']['ktp']) || empty($_SESSION['nikah_upload']['kk'])) {
        header('Location: nikah.php?langkah=2');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        if (empty($_POST['setuju'])) {
            $galat = 'Centang pernyataan sebelum mengirim.';
        } else {
            try {
                $db->beginTransaction();
                $idJenis = id_jenis_berkas($db, 'PENGANTAR_NIKAH');
                if (!$idJenis) {
                    throw new RuntimeException('Jenis berkas Nikah belum ada di database. Jalankan skema_berkas.sql.');
                }
                $dataForm = $_SESSION['nikah_draft'] + [
                    'nama'      => $saya['nama'],
                    'nik'       => $saya['nik'],
                    'desa'      => $w['nama_desa'],
                    'kecamatan' => $w['kecamatan'],
                    'kabupaten' => $w['kabupaten'],
                ];

                $sisip = sisipkan_pengajuan($db, (int) $saya['id'], $idJenis, $dataForm);
                $idPengajuan = $sisip['id'];

                foreach (['ktp', 'kk'] as $slot) {
                    $meta = $_SESSION['nikah_upload'][$slot];
                    $fin = pindahkan_berkas($meta, $idPengajuan, $slot);
                    $db->prepare('INSERT INTO pengajuan_lampiran
                                  (id_pengajuan, nama_dokumen, nama_file, path, tipe_file, ukuran)
                                  VALUES (?, ?, ?, ?, ?, ?)')
                       ->execute([$idPengajuan, $slot, $fin['nama_file'], $fin['path'], $fin['tipe_file'], $fin['ukuran']]);
                }
                $db->commit();

                $_SESSION['nikah_selesai'] = ['no' => $sisip['nomor']];
                unset($_SESSION['nikah_draft'], $_SESSION['nikah_upload']);
                header('Location: nikah.php?langkah=4&no=' . urlencode($sisip['nomor']));
                exit;
            } catch (Throwable $ex) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $galat = 'Pengajuan gagal dikirim. Coba lagi.';
                error_log('Nikah kirim gagal: ' . $ex->getMessage());
            }
        }
    }
}

$selesai = null;
if ($langkah === 4) {
    $no = (string) ($_GET['no'] ?? '');
    $selesai = ambil_pengajuan($db, $no, (int) $saya['id']);
    if (!$selesai || $selesai['kode_jenis'] !== 'PENGANTAR_NIKAH') {
        header('Location: nikah.php');
        exit;
    }
}

$d = $_SESSION['nikah_draft'];
$namaLangkah = [1 => 'Isi Data Diri', 2 => 'Unggah Dokumen', 3 => 'Tinjau', 4 => 'Selesai'];

$judul = 'Surat Pengantar Nikah | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css?v=3'];
$js = $langkah !== 4 ? 'assets/js/berkas.js' : '';
include __DIR__ . '/includes/header.php';
?>
<main class="halaman">
    <div class="wadah">
    <nav class="remah" aria-label="Jejak halaman">
        <a href="index.php">Home</a>/ <a href="pemberkasan.php">Pemberkasan</a>/ <a href="nikah.php">Pengantar Nikah</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
    </nav>

    <h1>Surat Pengantar Nikah</h1>
    <p class="sub"><?= e($konfig['deskripsi'] ?? '') ?></p>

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
            <div><h2>Form Pengajuan Pengantar Nikah</h2><p class="sub">Lengkapi data calon pengantin, orang tua, dan rencana pernikahan.</p></div>
        </div>

        <form method="post" action="nikah.php?langkah=1" class="form-berkas">
            <?= input_csrf() ?>
            <h3 class="bagian">Data Calon Pengantin</h3>
            <div class="dua-kolom">
                <label>Nama Lengkap <input type="text" name="nama_calon_pengantin" value="<?= e($d['nama_calon_pengantin']) ?>" required></label>
                <label>NIK <input type="text" name="nik_calon_pengantin" inputmode="numeric" maxlength="16" value="<?= e($d['nik_calon_pengantin']) ?>" required></label>
            </div>
            <div class="dua-kolom">
                <label>Tempat Lahir <input type="text" name="tempat_lahir" value="<?= e($d['tempat_lahir']) ?>" required></label>
                <label>Tanggal Lahir <input type="date" name="tanggal_lahir" value="<?= e($d['tanggal_lahir']) ?>" max="<?= date('Y-m-d') ?>" required></label>
            </div>
            <div class="dua-kolom">
                <label>Jenis Kelamin
                    <select name="jenis_kelamin" required>
                        <option value="">Pilih jenis kelamin</option>
                        <?php foreach (daftar_jenis_kelamin() as $jk): ?>
                            <option value="<?= e($jk) ?>" <?= $d['jenis_kelamin'] === $jk ? 'selected' : '' ?>><?= e($jk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Agama
                    <select name="agama" required>
                        <option value="">Pilih agama</option>
                        <?php foreach (daftar_agama() as $ag): ?>
                            <option value="<?= e($ag) ?>" <?= $d['agama'] === $ag ? 'selected' : '' ?>><?= e($ag) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="dua-kolom">
                <label>Pekerjaan <input type="text" name="pekerjaan" value="<?= e($d['pekerjaan']) ?>" required></label>
                <label>No. KK <input type="text" name="no_kk" inputmode="numeric" maxlength="16" value="<?= e($d['no_kk']) ?>" required></label>
            </div>
            <div class="dua-kolom">
                <label>Status Perkawinan
                    <select name="status_perkawinan" required>
                        <option value="">Pilih status</option>
                        <?php foreach (daftar_status_kawin() as $st): ?>
                            <option value="<?= e($st) ?>" <?= $d['status_perkawinan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Kewarganegaraan <input type="text" name="kewarganegaraan" value="<?= e($d['kewarganegaraan']) ?>" required></label>
            </div>
            <label class="penuh">Alamat Lengkap <textarea name="alamat_lengkap" rows="3" required><?= e($d['alamat_lengkap']) ?></textarea></label>

            <h3 class="bagian">Data Orang Tua</h3>
            <div class="dua-kolom">
                <label>Nama Ayah <input type="text" name="nama_ayah" value="<?= e($d['nama_ayah']) ?>" required></label>
                <label>NIK Ayah <input type="text" name="nik_ayah" inputmode="numeric" maxlength="16" value="<?= e($d['nik_ayah']) ?>" required></label>
            </div>
            <div class="dua-kolom">
                <label>Nama Ibu <input type="text" name="nama_ibu" value="<?= e($d['nama_ibu']) ?>" required></label>
                <label>NIK Ibu <input type="text" name="nik_ibu" inputmode="numeric" maxlength="16" value="<?= e($d['nik_ibu']) ?>" required></label>
            </div>
            <label class="penuh">Alamat Orang Tua <textarea name="alamat_orang_tua" rows="2" required><?= e($d['alamat_orang_tua']) ?></textarea></label>

            <h3 class="bagian">Rencana Pernikahan</h3>
            <div class="dua-kolom">
                <label>Nama Calon Pasangan <input type="text" name="nama_calon_pasangan" value="<?= e($d['nama_calon_pasangan']) ?>" required></label>
                <label>NIK Calon Pasangan <input type="text" name="nik_calon_pasangan" inputmode="numeric" maxlength="16" value="<?= e($d['nik_calon_pasangan']) ?>" required></label>
            </div>
            <div class="dua-kolom">
                <label>Tempat Pelaksanaan Pernikahan <input type="text" name="tempat_pernikahan" value="<?= e($d['tempat_pernikahan']) ?>" required></label>
                <label>KUA Tujuan <input type="text" name="nama_kua" value="<?= e($d['nama_kua']) ?>" placeholder="Contoh: KUA Kecamatan Kota" required></label>
            </div>
            <label>Rencana Tanggal Pernikahan <input type="date" name="tanggal_pernikahan" value="<?= e($d['tanggal_pernikahan']) ?>" required></label>

            <div class="aksi-form">
                <a href="pemberkasan.php" class="btn abu">Batal</a>
                <button type="submit" class="btn biru">Lanjut ke Unggah Dokumen</button>
            </div>
        </form>
    </section>

<?php elseif ($langkah === 2): ?>
    <section class="kartu-berkas">
        <div class="kepala-kartu-berkas">
            <span class="ikon-judul"><i data-lucide="upload-cloud" aria-hidden="true"></i></span>
            <div><h2>Unggah Dokumen Persyaratan</h2><p class="sub">Unggah KTP dan Kartu Keluarga (JPG/PNG/PDF, maks. 40 MB per file).</p></div>
        </div>

        <form method="post" action="nikah.php?langkah=2" id="form-unggah">
            <?= input_csrf() ?>
            <div class="grid-unggah">
                <?php foreach (['ktp' => 'Upload KTP', 'kk' => 'Upload KK'] as $slot => $judulSlot):
                    $sudah = $_SESSION['nikah_upload'][$slot] ?? null; ?>
                    <div class="kotak-unggah">
                        <strong><?= e($judulSlot) ?></strong>
                        <div class="dropzone <?= $sudah ? 'terisi' : '' ?>" data-slot="<?= e($slot) ?>" data-ctx="nikah">
                            <div class="dropzone-isi">
                                <?php if ($sudah): ?>
                                    <strong><?= e($sudah['nama_asli']) ?></strong>
                                    <span>Berhasil diunggah · <?= e(format_ukuran_file((int) $sudah['ukuran'])) ?></span>
                                <?php else: ?>
                                    <span class="ikon-plus">+</span>
                                    <strong>Seret &amp; lepas atau klik untuk memilih berkas</strong>
                                    <span>JPG, PNG, atau PDF · Maksimal 40 MB</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="<?= e($slot) ?>" accept=".jpg,.jpeg,.png,.pdf" hidden>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p id="galat-unggah" class="galat" role="alert" hidden></p>
            <p class="catatan-unggah">Pastikan dokumen terbaca jelas. Unggah dapat diulang sebelum dikirim.</p>
            <div class="aksi-form">
                <a href="nikah.php?langkah=1" class="btn abu">Sebelumnya</a>
                <button type="submit" class="btn biru" id="btn-lanjut-unggah">Lanjut ke Tinjauan</button>
            </div>
        </form>
    </section>

<?php elseif ($langkah === 3): ?>
    <section class="kartu-berkas">
        <div class="kepala-kartu-berkas">
            <span class="ikon-judul"><i data-lucide="file-check-2" aria-hidden="true"></i></span>
            <div><h2>Tinjau Data Pengajuan</h2><p class="sub">Pastikan semua data sudah benar sebelum dikirim.</p></div>
        </div>
        <div class="tinjau-grid">
            <div><small>Nama Calon Pengantin</small><strong><?= e($d['nama_calon_pengantin']) ?></strong></div>
            <div><small>NIK</small><strong><?= e($d['nik_calon_pengantin']) ?></strong></div>
            <div><small>Tempat, Tanggal Lahir</small><strong><?= e($d['tempat_lahir']) ?>, <?= e(tanggal_id($d['tanggal_lahir'])) ?></strong></div>
            <div><small>Agama / Status</small><strong><?= e($d['agama']) ?> / <?= e($d['status_perkawinan']) ?></strong></div>
            <div><small>Nama Ayah</small><strong><?= e($d['nama_ayah']) ?></strong></div>
            <div><small>Nama Ibu</small><strong><?= e($d['nama_ibu']) ?></strong></div>
            <div><small>Calon Pasangan</small><strong><?= e($d['nama_calon_pasangan']) ?> (<?= e($d['nik_calon_pasangan']) ?>)</strong></div>
            <div><small>Rencana Pernikahan</small><strong><?= e(tanggal_id($d['tanggal_pernikahan'])) ?>, <?= e($d['tempat_pernikahan']) ?></strong></div>
            <div><small>KUA Tujuan</small><strong><?= e($d['nama_kua']) ?></strong></div>
        </div>
        <div class="tinjau-dok">
            <span class="label">Dokumen Terunggah</span>
            <ul>
                <li>KTP: <?= e($_SESSION['nikah_upload']['ktp']['nama_asli'] ?? '-') ?></li>
                <li>KK: <?= e($_SESSION['nikah_upload']['kk']['nama_asli'] ?? '-') ?></li>
            </ul>
        </div>
        <form method="post" action="nikah.php?langkah=3" class="form-berkas">
            <?= input_csrf() ?>
            <label class="cek-setuju"><input type="checkbox" name="setuju" value="1" required> <span>Saya menyatakan bahwa data yang saya isi benar dan dapat dipertanggungjawabkan.</span></label>
            <div class="aksi-form">
                <a href="nikah.php?langkah=2" class="btn abu">Sebelumnya</a>
                <button type="submit" class="btn biru">Kirim Pengajuan</button>
            </div>
        </form>
    </section>

<?php elseif ($langkah === 4 && $selesai): ?>
    <section class="kartu-berkas sukses-berkas">
        <div class="ikon-sukses"><?= ikon('centang') ?></div>
        <h2>Pengajuan Berhasil Dikirim</h2>
        <p>Pengajuan berkas Anda akan diverifikasi oleh admin.<br>Anda akan menerima notifikasi setiap kali ada perubahan status.</p>
        <div class="ringkasan-sukses">
            <div><small>Nomor Pengajuan</small><strong><?= e($selesai['nomor_pengajuan']) ?></strong></div>
            <div><small>Tanggal Pengajuan</small><strong><?= e(tanggal_id($selesai['tanggal_pengajuan'])) ?></strong></div>
            <div><small>Jenis Berkas</small><strong><?= e($selesai['nama_berkas']) ?></strong></div>
            <div><small>Status</small><span class="lencana <?= e(kelas_status_berkas($selesai['status'])) ?>"><?= e(STATUS_BERKAS[$selesai['status']]) ?></span></div>
        </div>
        <div class="aksi-form tengah">
            <a href="status_berkas.php?no=<?= urlencode($selesai['nomor_pengajuan']) ?>" class="btn biru">Lihat Status Pengajuan</a>
            <a href="pemberkasan.php" class="btn abu">Kembali ke Pembuatan Berkas</a>
        </div>
    </section>
<?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
