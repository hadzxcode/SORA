<?php
// Pengajuan Surat Keterangan Domisili, 4 langkah.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login();
$db = db();
$w = wilayah_simulasi();
$konfig = konfig_berkas('SK_DOMISILI');

$langkah = min(max((int) ($_GET['langkah'] ?? 1), 1), 4);
$galat = '';

$defaultData = [
    'nama'                 => $saya['nama'],
    'nik'                  => $saya['nik'],
    'tempat_lahir'         => '',
    'tanggal_lahir'        => '',
    'jenis_kelamin'        => '',
    'agama'                => '',
    'pekerjaan'            => '',
    'no_kk'                => '',
    'status_perkawinan'    => '',
    'kewarganegaraan'      => 'WNI',
    'jalan'                => '',
    'rt'                   => '001',
    'rw'                   => '002',
    'keperluan_sktm'       => '',
    'instansi_tujuan'      => '',
    'penghasilan_bulanan'  => '',
    'jumlah_tanggungan'    => '',
];
if (empty($_SESSION['domisili_draft'])) {
    $_SESSION['domisili_draft'] = $defaultData;
}
if (empty($_SESSION['domisili_upload'])) {
    $_SESSION['domisili_upload'] = [];
}

$_SESSION['domisili_draft'] += $defaultData; // draft lama belum punya nama/nik

// ---- Langkah 1: simpan draft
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
    } elseif ($d['tempat_lahir'] === '' || $d['pekerjaan'] === '' || $d['jalan'] === ''
        || $d['instansi_tujuan'] === '' || $d['rt'] === '' || $d['rw'] === '') {
        $galat = 'Semua kolom wajib diisi.';
    } elseif (!DateTimeImmutable::createFromFormat('!Y-m-d', $d['tanggal_lahir'])
              || $d['tanggal_lahir'] > date('Y-m-d')) {
        $galat = 'Tanggal lahir belum benar.';
    } elseif (!in_array($d['jenis_kelamin'], daftar_jenis_kelamin(), true)) {
        $galat = 'Pilih jenis kelamin.';
    } elseif (!in_array($d['agama'], daftar_agama(), true)) {
        $galat = 'Pilih agama.';
    } elseif (!preg_match('/^\d{16}$/', $d['no_kk'])) {
        $galat = 'Nomor KK harus 16 angka.';
    } elseif (!in_array($d['status_perkawinan'], daftar_status_kawin(), true)) {
        $galat = 'Pilih status perkawinan.';
    } elseif (!array_key_exists($d['keperluan_sktm'], daftar_keperluan_domisili())) {
        $galat = 'Pilih keperluan domisili.';
    } elseif (!preg_match('/^\d{1,3}$/', $d['rt']) || !preg_match('/^\d{1,3}$/', $d['rw'])) {
        $galat = 'RT dan RW berupa angka 1–3 digit.';
    } else {
        $_SESSION['domisili_draft'] = $d;
        header('Location: domisili.php?langkah=2');
        exit;
    }
    $_SESSION['domisili_draft'] = $d;
}

// ---- Langkah 2: unggah (AJAX sudah menangani upload; submit hanya lanjut)
if ($langkah === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!empty($_SESSION['domisili_upload']['ktp']) && !empty($_SESSION['domisili_upload']['kk'])) {
        header('Location: domisili.php?langkah=3');
        exit;
    }
    $galat = 'Unggah KTP dan KK terlebih dahulu.';
}

// ---- Langkah 3: tinjau dan kirim
if ($langkah === 3) {
    if (empty($_SESSION['domisili_upload']['ktp']) || empty($_SESSION['domisili_upload']['kk'])) {
        header('Location: domisili.php?langkah=2');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        if (empty($_POST['setuju'])) {
            $galat = 'Centang pernyataan sebelum mengirim.';
        } else {
            try {
                $db->beginTransaction();
                $idJenis = id_jenis_berkas($db, 'SK_DOMISILI');
                if (!$idJenis) {
                    throw new RuntimeException('Jenis berkas Domisili belum ada di database. Jalankan skema_berkas.sql.');
                }
                $dataForm = $_SESSION['domisili_draft'] + [
                    'nama'      => $saya['nama'],
                    'nik'       => $saya['nik'],
                    'desa'      => $w['nama_desa'],
                    'kecamatan' => $w['kecamatan'],
                    'kabupaten' => $w['kabupaten'],
                ];

                $sisip = sisipkan_pengajuan($db, (int) $saya['id'], $idJenis, $dataForm);
                $idPengajuan = $sisip['id'];

                foreach (['ktp', 'kk'] as $slot) {
                    $meta = $_SESSION['domisili_upload'][$slot];
                    $fin = pindahkan_berkas($meta, $idPengajuan, $slot);
                    $db->prepare('INSERT INTO pengajuan_lampiran
                                  (id_pengajuan, nama_dokumen, nama_file, path, tipe_file, ukuran)
                                  VALUES (?, ?, ?, ?, ?, ?)')
                       ->execute([
                           $idPengajuan, $slot, $fin['nama_file'], $fin['path'],
                           $fin['tipe_file'], $fin['ukuran'],
                       ]);
                }
                $db->commit();

                unset($_SESSION['domisili_draft'], $_SESSION['domisili_upload']);
                header('Location: domisili.php?langkah=4&no=' . urlencode($sisip['nomor']));
                exit;
            } catch (Throwable $ex) {
                $db->rollBack();
                error_log('Domisili kirim gagal: ' . $ex->getMessage());
                $galat = 'Pengajuan gagal dikirim. Coba lagi.';
            }
        }
    }
}

// ---- Langkah 4: sukses
$selesai = null;
if ($langkah === 4) {
    $no = (string) ($_GET['no'] ?? '');
    $selesai = ambil_pengajuan($db, $no, (int) $saya['id']);
    if (!$selesai || $selesai['kode_jenis'] !== 'SK_DOMISILI') {
        header('Location: domisili.php');
        exit;
    }
}

$d = $_SESSION['domisili_draft'];
$namaLangkah = [1 => 'Isi Data Diri', 2 => 'Unggah Dokumen', 3 => 'Tinjau', 4 => 'Selesai'];

$judul = 'Surat Keterangan Domisili | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css'];
$js = $langkah !== 4 ? 'assets/js/berkas.js' : '';
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="pemberkasan.php">Pemberkasan</a>/ <a href="domisili.php">Domisili</a>/ <span><?= e($namaLangkah[$langkah]) ?></span>
        </nav>

        <h1>Surat Keterangan Domisili</h1>
        <p class="sub"><?= e($konfig['deskripsi']) ?></p>

        <ol class="langkah-berkas" aria-label="Tahapan pengajuan">
            <?php foreach ($namaLangkah as $no => $nama): ?>
                <li class="<?= $no < $langkah ? 'selesai' : ($no === $langkah ? 'aktif' : '') ?>">
                    <span><?= $no < $langkah ? ikon('centang') : $no ?></span>
                    <em><?= e($nama) ?></em>
                </li>
            <?php endforeach; ?>
        </ol>

<?php if ($langkah === 1): ?>
        <section class="kartu-berkas">
            <div class="kepala-kartu-berkas">
                <h2>Data Pengajuan</h2>
                <p>Nama dan NIK terisi dari akun Anda dan bisa diubah</p>
            </div>

            <form method="post" action="domisili.php?langkah=1" class="form-berkas">
                <?= input_csrf() ?>
                <div class="grid-2">
                    <label>Nama Lengkap
                        <input name="nama" maxlength="100" value="<?= e($d['nama']) ?>" required>
                    </label>
                    <label>NIK
                        <input name="nik" inputmode="numeric" maxlength="16" pattern="\d{16}" value="<?= e($d['nik']) ?>" required>
                    </label>
                    <label>Tempat Lahir
                        <input name="tempat_lahir" placeholder="Contoh: Kota Kudus" value="<?= e($d['tempat_lahir']) ?>" required>
                    </label>
                    <label>Tanggal Lahir
                        <input type="date" name="tanggal_lahir" value="<?= e($d['tanggal_lahir']) ?>" max="<?= date('Y-m-d') ?>" required>
                    </label>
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
                    <label>Pekerjaan
                        <input name="pekerjaan" placeholder="Contoh: Petani / Pelajar / Karyawan" value="<?= e($d['pekerjaan']) ?>" required>
                    </label>
                    <label>Nomor KK
                        <input name="no_kk" placeholder="16 angka nomor Kartu Keluarga" inputmode="numeric" maxlength="16" pattern="\d{16}" value="<?= e($d['no_kk']) ?>" required>
                    </label>
                    <label>Status Perkawinan
                        <select name="status_perkawinan" required>
                            <option value="">Pilih status perkawinan</option>
                            <?php foreach (daftar_status_kawin() as $sk): ?>
                                <option value="<?= e($sk) ?>" <?= $d['status_perkawinan'] === $sk ? 'selected' : '' ?>><?= e($sk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Kewarganegaraan
                        <input name="kewarganegaraan" value="<?= e($d['kewarganegaraan']) ?>" placeholder="WNI" required>
                    </label>
                    <label>RT
                        <input name="rt" value="<?= e($d['rt']) ?>" placeholder="001" pattern="\d{1,3}" maxlength="3" required>
                    </label>
                    <label>RW
                        <input name="rw" value="<?= e($d['rw']) ?>" placeholder="002" pattern="\d{1,3}" maxlength="3" required>
                    </label>
                    <label class="penuh">Alamat Sesuai KTP
                        <textarea name="jalan" rows="3" placeholder="Contoh: Jalan Merdeka No. 10" required><?= e($d['jalan']) ?></textarea>
                    </label>
                    <label>Tujuan Penggunaan Domisili
                        <select name="keperluan_sktm" required>
                            <option value="">Pilih keperluan</option>
                            <?php foreach (daftar_keperluan_domisili() as $nilai => $teks): ?>
                                <option value="<?= e($nilai) ?>" <?= $d['keperluan_sktm'] === $nilai ? 'selected' : '' ?>><?= e($teks) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Instansi Tujuan
                        <input name="instansi_tujuan" placeholder="Contoh: Universitas Muria Kudus" value="<?= e($d['instansi_tujuan']) ?>" required>
                    </label>
                    <label>Penghasilan Bulanan (opsional)
                        <input name="penghasilan_bulanan" type="number" min="0" step="1000" placeholder="Contoh: 1500000" value="<?= e($d['penghasilan_bulanan']) ?>">
                    </label>
                    <label>Jumlah Tanggungan (opsional)
                        <input name="jumlah_tanggungan" type="number" min="0" placeholder="Contoh: 3" value="<?= e($d['jumlah_tanggungan']) ?>">
                    </label>
                </div>

                <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>

                <div class="aksi-bawah">
                    <a href="pemberkasan.php" class="btn abu">Batal</a>
                    <button type="submit" class="btn">Lanjut</button>
                </div>
            </form>
        </section>

<?php elseif ($langkah === 2): ?>
        <form method="post" action="domisili.php?langkah=2" id="form-unggah">
            <?= input_csrf() ?>
            <div class="grid-unggah">
                <?php foreach (['ktp' => 'Upload KTP', 'kk' => 'Upload KK'] as $slot => $judulUnggah):
                    $sudah = $_SESSION['domisili_upload'][$slot] ?? null; ?>
                    <div class="kotak-unggah">
                        <strong><?= e($judulUnggah) ?></strong>
                        <div class="dropzone <?= $sudah ? 'terisi' : '' ?>" data-slot="<?= e($slot) ?>" data-ctx="domisili">
                            <div class="dropzone-isi">
                                <?php if ($sudah): ?>
                                    <strong><?= e($sudah['nama_asli']) ?></strong>
                                    <span>Berhasil diunggah · <?= e(format_ukuran_file($sudah['ukuran'])) ?></span>
                                <?php else: ?>
                                    <span class="ikon-plus">+</span>
                                    <strong>Seret &amp; lepas atau klik untuk memilih berkas</strong>
                                    <span>Maksimal 40 MB (JPG, PNG, PDF)</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="<?= e($slot) ?>" accept=".jpg,.jpeg,.png,.pdf" hidden>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="kotak-syarat">
                    <strong>Dokumen persyaratan</strong>
                    <ul>
                        <li>KTP <em>(Wajib)</em></li>
                        <li>Kartu Keluarga KK <em>(Wajib)</em></li>
                    </ul>
                </div>
            </div>

            <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
            <p id="galat-unggah" class="galat" role="alert" hidden></p>

            <div class="aksi-bawah">
                <a href="domisili.php?langkah=1" class="btn abu">Batal</a>
                <button type="submit" class="btn">Lanjut</button>
            </div>
        </form>

<?php elseif ($langkah === 3): ?>
        <section class="kartu-berkas">
            <div class="kepala-kartu-berkas">
                <h2>Tinjau Pengajuan</h2>
                <p>Periksa kembali data dari dokumen sebelum dikirim</p>
            </div>

            <div class="judul-bagian">
                <h3>Data</h3>
                <a href="domisili.php?langkah=1" class="tautan">Ubah</a>
            </div>

            <div class="tinjau-grid">
                <div><small>Pemohon</small><strong><?= e($d['nama']) ?></strong></div>
                <div><small>NIK</small><strong><?= e($d['nik']) ?></strong></div>
                <div><small>Tempat, Tanggal Lahir</small><strong><?= e($d['tempat_lahir']) ?>, <?= e(tanggal_id($d['tanggal_lahir'])) ?></strong></div>
                <div><small>Jenis Kelamin</small><strong><?= e($d['jenis_kelamin']) ?></strong></div>
                <div><small>Alamat Pemohon</small><strong><?= e($d['jalan']) ?>, RT <?= e($d['rt']) ?>/RW <?= e($d['rw']) ?>, Desa <?= e($w['nama_desa']) ?>, Kec. <?= e($w['kecamatan']) ?></strong></div>
                <div><small>Pekerjaan</small><strong><?= e($d['pekerjaan']) ?></strong></div>
                <div><small>Tujuan Penggunaan</small><strong><?= e(daftar_keperluan_domisili()[$d['keperluan_sktm']] ?? $d['keperluan_sktm']) ?></strong></div>
                <div><small>Instansi Tujuan</small><strong><?= e($d['instansi_tujuan']) ?></strong></div>
                <div><small>Agama</small><strong><?= e($d['agama']) ?></strong></div>
                <div><small>Status Perkawinan</small><strong><?= e($d['status_perkawinan']) ?></strong></div>
                <div><small>No. KK</small><strong><?= e($d['no_kk']) ?></strong></div>
                <div><small>Kewarganegaraan</small><strong><?= e($d['kewarganegaraan']) ?></strong></div>
            </div>

            <div class="judul-bagian" style="margin-top:22px">
                <h3>Dokumen</h3>
                <a href="domisili.php?langkah=2" class="tautan">Ubah</a>
            </div>
            <ul class="daftar-dokumen">
                <li><span>KTP</span><strong class="terunggah">Terunggah</strong></li>
                <li><span>KK</span><strong class="terunggah">Terunggah</strong></li>
            </ul>

            <form method="post" action="domisili.php?langkah=3">
                <?= input_csrf() ?>
                <label class="centang-setuju">
                    <input type="checkbox" name="setuju" value="1" required>
                    <span>Saya menyatakan data dan dokumen yang saya kirim benar dan dapat dipertanggungjawabkan.</span>
                </label>
                <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>

                <div class="aksi-bawah">
                    <a href="pemberkasan.php" class="btn abu">Batal</a>
                    <button type="submit" class="btn">Kirim Pengajuan</button>
                </div>
            </form>
        </section>

<?php else: ?>
        <section class="kartu-selesai">
            <div class="lingkaran-centang"><?= ikon('centang') ?></div>
            <h2>Pengajuan Terkirim</h2>
            <p>Pengajuan berkas Anda akan diverifikasi oleh admin.<br>Anda akan menerima notifikasi setiap kali ada perubahan status.</p>

            <div class="ringkas-selesai">
                <div>
                    <small>Nomor Pengajuan</small>
                    <strong><?= e($selesai['nomor_pengajuan']) ?></strong>
                </div>
                <div>
                    <small>Status</small>
                    <span class="lencana <?= e(kelas_status_berkas($selesai['status'])) ?>"><?= e(STATUS_BERKAS[$selesai['status']]) ?></span>
                </div>
            </div>

            <div class="aksi-tengah">
                <a href="pemberkasan.php" class="btn abu">Kembali ke pembuatan berkas</a>
                <a href="status_berkas.php?no=<?= urlencode($selesai['nomor_pengajuan']) ?>" class="btn">Lihat Status Berkas</a>
            </div>
        </section>
<?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>