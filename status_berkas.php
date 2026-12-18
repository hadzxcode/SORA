<?php
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login();
$db = db();
$no = (string) ($_GET['no'] ?? '');
if ($no === '') {
    header('Location: pemberkasan.php');
    exit;
}

$p = ambil_pengajuan($db, $no, (int) $saya['id']);
if (!$p) {
    http_response_code(404);
    exit('Pengajuan tidak ditemukan.');
}

$w = wilayah_simulasi();
$galat = '';
$configRevisi = konfig_berkas($p['kode_jenis']) ?? [];
$opsionalRevisi = $configRevisi['field_opsional'] ?? [];
$fieldRevisi = array_values(array_unique(array_merge(
    ['nama', 'nik'],
    $configRevisi['field'] ?? [],
    $opsionalRevisi
)));
$fieldInputRevisi = $fieldRevisi;
$opsiFormRevisi = [
    'jenis_kelamin' => daftar_jenis_kelamin(),
    'agama' => daftar_agama(),
    'status_perkawinan' => daftar_status_kawin(),
];
if ($p['kode_jenis'] === 'SK_DOMISILI') {
    $opsiFormRevisi['keperluan_sktm'] = array_keys(daftar_keperluan_domisili());
} elseif (in_array($p['kode_jenis'], ['SKTM'], true)) {
    $opsiFormRevisi['keperluan_sktm'] = array_keys(daftar_keperluan_sktm());
}

// ---- Simpan perubahan data dan/atau dokumen pengganti setelah revisi admin.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_perbaikan'])) {
    cek_csrf();
    if ($p['status'] !== 'revisi') {
        $galat = 'Pengajuan tidak dalam status revisi.';
    } else {
        $dataBaru = $p['data'];
        foreach ($fieldInputRevisi as $kunci) {
            $dataBaru[$kunci] = trim((string) ($_POST[$kunci] ?? ''));
        }
        $_SESSION['berkas_revisi_data'][$no] = $dataBaru;

        foreach (array_merge(['nama', 'nik'], array_diff($configRevisi['field'] ?? [], $opsionalRevisi)) as $wajib) {
            if (trim((string) ($dataBaru[$wajib] ?? '')) === '') {
                $galat = 'Kolom ' . strtolower($wajib) . ' wajib diisi.';
                break;
            }
        }

        if ($galat === '') {
            foreach ($opsiFormRevisi as $kunci => $pilihan) {
                if (!in_array($kunci, $fieldInputRevisi, true)) {
                    continue;
                }
                if (!in_array((string) ($dataBaru[$kunci] ?? ''), $pilihan, true)) {
                    $galat = 'Pilihan ' . strtolower($kunci) . ' belum benar.';
                    break;
                }
            }
        }

        if ($galat === '') {
            foreach ($fieldInputRevisi as $kunci) {
                $nilai = trim((string) ($dataBaru[$kunci] ?? ''));
                if ($nilai === '') {
                    continue;
                }
                if (in_array($kunci, ['tanggal_lahir', 'tanggal_kematian', 'tanggal_pernikahan'], true)) {
                    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
                    if (!$tanggal || $tanggal->format('Y-m-d') !== $nilai) {
                        $galat = 'Format tanggal belum benar.';
                        break;
                    }
                } elseif ($kunci === 'waktu_kematian' && !preg_match('/^\d{2}:\d{2}$/', $nilai)) {
                    $galat = 'Format waktu kematian belum benar.';
                    break;
                } elseif (in_array($kunci, ['rt', 'rw'], true) && !preg_match('/^\d{1,3}$/', $nilai)) {
                    $galat = 'RT dan RW harus berupa angka 1–3 digit.';
                    break;
                } elseif (preg_match('/^(nik_|nik$)|(_nik$)|(^no_kk)/', $kunci) && !preg_match('/^\d{16}$/', $nilai)) {
                    $galat = 'NIK dan nomor KK harus terdiri dari 16 angka.';
                    break;
                } elseif (in_array($kunci, ['no_telpon', 'nomor_pelapor'], true) && !preg_match('/^[0-9+().\-\s]{8,20}$/', $nilai)) {
                    $galat = 'Nomor telepon belum benar.';
                    break;
                } elseif (in_array($kunci, ['modal', 'penghasilan_bulanan', 'jumlah_tanggungan'], true)
                    && (!is_numeric($nilai) || (float) $nilai < 0 || ($kunci === 'modal' && (float) $nilai <= 0))) {
                    $galat = 'Nilai modal/penghasilan/tanggungan belum benar.';
                    break;
                }
            }
        }

        $dataBerubah = false;
        foreach ($fieldInputRevisi as $kunci) {
            if (trim((string) ($p['data'][$kunci] ?? '')) !== trim((string) ($dataBaru[$kunci] ?? ''))) {
                $dataBerubah = true;
                break;
            }
        }
        $baru = $_SESSION['berkas_revisi'][$no] ?? [];
        if ($galat === '' && !$baru && !$dataBerubah) {
            $galat = 'Ubah data sesuai catatan admin atau unggah dokumen pengganti sebelum mengirim.';
        }

        if ($galat === '') {
            try {
                $fileLama = [];
                $db->beginTransaction();
                foreach ($baru as $slot => $meta) {
                    $st = $db->prepare('SELECT id_lampiran, path FROM pengajuan_lampiran
                                        WHERE id_pengajuan = ? AND nama_dokumen = ?');
                    $st->execute([$p['id_pengajuan'], $slot]);
                    $lama = $st->fetch();
                    $fin = pindahkan_berkas($meta, (int) $p['id_pengajuan'], $slot);

                    if ($lama) {
                        $pathLama = __DIR__ . '/' . ltrim($lama['path'], '/');
                        $fileLama[] = $pathLama;
                        $db->prepare('UPDATE pengajuan_lampiran
                                      SET nama_file = ?, path = ?, tipe_file = ?, ukuran = ?, waktu_unggah = NOW()
                                      WHERE id_lampiran = ?')
                           ->execute([$fin['nama_file'], $fin['path'], $fin['tipe_file'], $fin['ukuran'], $lama['id_lampiran']]);
                    } else {
                        $db->prepare('INSERT INTO pengajuan_lampiran
                                      (id_pengajuan, nama_dokumen, nama_file, path, tipe_file, ukuran)
                                      VALUES (?, ?, ?, ?, ?, ?)')
                           ->execute([$p['id_pengajuan'], $slot, $fin['nama_file'], $fin['path'], $fin['tipe_file'], $fin['ukuran']]);
                    }
                }
                $db->prepare("UPDATE pengajuan_berkas
                              SET data_form = ?, status = 'diajukan', catatan = NULL
                              WHERE id_pengajuan = ?")
                   ->execute([json_encode($dataBaru, JSON_UNESCAPED_UNICODE), $p['id_pengajuan']]);
                $db->commit();
                // Hapus berkas lama setelah commit, agar tidak hilang bila transaksi gagal.
                array_map('unlink', array_filter($fileLama, 'is_file'));
                unset($_SESSION['berkas_revisi'][$no], $_SESSION['berkas_revisi_data'][$no]);
                header('Location: status_berkas.php?no=' . urlencode($no) . '&ok=1');
                exit;
            } catch (Throwable $ex) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Revisi gagal: ' . $ex->getMessage());
                $galat = 'Gagal menyimpan perbaikan. Data dan berkas Anda tetap bisa diperiksa kembali.';
            }
        }
    }
}

$d = $p['data'];
$status = $p['status'];
$timeline = linimasa_berkas($status);
$dokumen = $p['lampiran'];
$catatan = trim((string) ($p['catatan'] ?? ''));
$adaHasil = !empty($p['file_hasil_path']) && is_file(__DIR__ . '/' . ltrim($p['file_hasil_path'], '/'));

$pesanStatus = match ($status) {
    'diajukan'     => 'Pengajuan Anda sudah diterima dan sedang menunggu pemeriksaan admin.',
    'diverifikasi' => 'Admin sedang memeriksa kelengkapan berkas dan persyaratan Anda.',
    'revisi'       => 'Admin meminta perbaikan. Periksa catatan, ubah data yang perlu diperbaiki dan/atau unggah dokumen pengganti.',
    'disetujui'    => $adaHasil
        ? 'Pengajuan Anda disetujui. Dokumen hasil siap diunduh di bawah.'
        : 'Pengajuan Anda disetujui. Dokumen hasil sedang diterbitkan admin.',
    'ditolak'      => 'Pengajuan Anda ditolak. Periksa catatan dari admin di bawah.',
    default        => '',
};

$labelData = [
    'nama'              => 'Pemohon',
    'nik'               => 'NIK',
    'tempat_lahir'      => 'Tempat Lahir',
    'tanggal_lahir'     => 'Tanggal Lahir',
    'jenis_kelamin'     => 'Jenis Kelamin',
    'agama'             => 'Agama',
    'pekerjaan'         => 'Pekerjaan',
    'no_kk'             => 'Nomor KK',
    'status_perkawinan' => 'Status Perkawinan',
    'kewarganegaraan'   => 'Kewarganegaraan',
    'jalan'             => 'Alamat Sesuai KTP',
    'rt'                => 'RT',
    'rw'                => 'RW',
    'desa'              => 'Desa',
    'kecamatan'         => 'Kecamatan',
    'kabupaten'         => 'Kabupaten',
    'alamat_lengkap'    => 'Alamat Lengkap',
    'no_telpon'         => 'Nomor Telepon',
    'modal'             => 'Modal Usaha',
    'npwp'              => 'NPWP',
    'kegiatan_usaha'    => 'Kegiatan Usaha',
    'nama_calon_pengantin' => 'Nama Calon Pengantin',
    'nik_calon_pengantin'  => 'NIK Calon Pengantin',
    'nama_ayah'         => 'Nama Ayah',
    'nik_ayah'          => 'NIK Ayah',
    'nama_ibu'          => 'Nama Ibu',
    'nik_ibu'           => 'NIK Ibu',
    'alamat_orang_tua'  => 'Alamat Orang Tua',
    'nama_calon_pasangan' => 'Nama Calon Pasangan',
    'nik_calon_pasangan'  => 'NIK Calon Pasangan',
    'tempat_pernikahan' => 'Tempat Pelaksanaan Pernikahan',
    'nama_kua'          => 'KUA Tujuan',
    'tanggal_pernikahan'=> 'Rencana Tanggal Pernikahan',
    'nama_almarhum'     => 'Nama Almarhum/Almarhumah',
    'nik_almarhum'      => 'NIK Almarhum/Almarhumah',
    'no_kk_almarhum'    => 'No. KK Almarhum/Almarhumah',
    'hari_kematian'     => 'Hari Kematian',
    'tanggal_kematian'  => 'Tanggal Kematian',
    'waktu_kematian'    => 'Waktu Kematian',
    'tempat_kematian'   => 'Tempat Meninggal',
    'alamat_tempat_kematian' => 'Alamat Tempat Meninggal',
    'nama_pelapor'      => 'Nama Pelapor',
    'nik_pelapor'       => 'NIK Pelapor',
    'hubungan_pelapor'  => 'Hubungan dengan Almarhum',
    'nomor_pelapor'     => 'Nomor Telepon Pelapor',
    'alamat_pelapor'    => 'Alamat Pelapor',
    'keperluan_sktm'    => (($p['kode_jenis'] ?? '') === 'SK_DOMISILI' ? 'Tujuan Penggunaan Domisili' : 'Tujuan Penggunaan'),
    'instansi_tujuan'   => 'Instansi Tujuan',
    'penghasilan_bulanan' => 'Penghasilan Bulanan',
    'jumlah_tanggungan' => 'Jumlah Tanggungan',
];
$wilayahField = ['desa' => $w['nama_desa'], 'kecamatan' => $w['kecamatan'], 'kabupaten' => $w['kabupaten']];

$dokumenKonfig = konfig_berkas($p['kode_jenis'])['dokumen'] ?? [];
if (!$dokumenKonfig) {
    $dokumenKonfig = [
        'ktp' => ['label' => 'KTP'],
        'kk'  => ['label' => 'Kartu Keluarga KK'],
    ];
}
$dataDraftRevisi = $_SESSION['berkas_revisi_data'][$no] ?? $d;
$labelRevisi = [
    'nama' => 'Nama Pemohon',
    'nik' => 'NIK Pemohon',
    'no_kk' => 'Nomor KK',
    'no_kk_almarhum' => 'Nomor KK Almarhum/Almarhumah',
    'keperluan_sktm' => 'Keperluan Surat',
    'no_telpon' => 'Nomor Telepon',
    'nomor_pelapor' => 'Nomor Telepon Pelapor',
    'modal' => 'Modal Usaha (Rp)',
    'npwp' => 'NPWP (opsional)',
    'kegiatan_usaha' => 'Kegiatan dan Bidang Usaha',
    'jalan' => 'Alamat Sesuai KTP',
    'nama_almahrum' => 'Nama Almarhum/Almarhumah',
    'nik_almahrum' => 'NIK Almarhum/Almarhumah',
    'hubungan_pelapor' => 'Hubungan dengan Almarhum',
    'nama_calon_pengantin' => 'Nama Calon Pengantin',
    'nik_calon_pengantin' => 'NIK Calon Pengantin',
    'nama_calon_pasangan' => 'Nama Calon Pasangan',
    'nik_calon_pasangan' => 'NIK Calon Pasangan',
    'tempat_pernikahan' => 'Tempat Pelaksanaan Pernikahan',
    'tanggal_pernikahan' => 'Rencana Tanggal Pernikahan',
];
$textareaRevisi = ['jalan', 'alamat_lengkap', 'alamat_orang_tua', 'alamat_tempat_kematian', 'alamat_pelapor', 'kegiatan_usaha'];
$wajibRevisi = array_merge(['nama', 'nik'], array_diff($configRevisi['field'] ?? [], $opsionalRevisi));

$judul = 'Status Berkas | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css'];
$js = 'assets/js/berkas.js?v=revision-1';
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="pemberkasan.php">Pemberkasan</a>/ <span>Status Berkas</span>
        </nav>

        <h1><?= e($p['nama_berkas']) ?></h1>
        <p class="sub"><?= e((string) ($p['deskripsi'] ?? '')) ?></p>

        <?php if (!empty($_GET['ok'])): ?>
            <p class="info" role="status">Perbaikan berhasil dikirim. Pengajuan masuk antrean ulang admin.</p>
        <?php endif; ?>

        <section class="kartu-status-berkas">
            <div class="status-kepala">
                <div>
                    <strong><?= e($p['nama_berkas']) ?></strong>
                    <small>Nomor Pengajuan: <?= e($p['nomor_pengajuan']) ?></small>
                </div>
                <span class="lencana <?= e(kelas_status_berkas($status)) ?>"><?= e(STATUS_BERKAS[$status]) ?></span>
            </div>

            <div class="info-ringkas">
                <div><small>Pemohon</small><strong><?= e($d['nama'] ?? $saya['nama']) ?></strong></div>
                <div><small>NIK</small><strong><?= e($d['nik'] ?? $saya['nik']) ?></strong></div>
                <div><small>Nomor Pengajuan</small><strong><?= e($p['nomor_pengajuan']) ?></strong></div>
                <div><small>Tanggal Pengajuan</small><strong><?= e(tanggal_id($p['tanggal_pengajuan'])) ?></strong></div>
            </div>

            <?php if ($pesanStatus !== ''): ?>
                <p class="info" role="status"><?= e($pesanStatus) ?></p>
            <?php endif; ?>

            <?php if ($status === 'disetujui' && !empty($p['nomor_surat'])): ?>
                <p class="info" role="status">Nomor surat: <?= e($p['nomor_surat']) ?></p>
            <?php endif; ?>

            <?php if ($status === 'disetujui' && $adaHasil): ?>
                <div class="kotak-hasil" role="status">
                    <div>
                        <strong>Dokumen Anda sudah terbit</strong>
                        <small>Unduh surat keterangan dalam bentuk PDF. Ini adalah dokumen simulasi, bukan surat resmi.</small>
                    </div>
                    <a class="btn" href="pemberkasan/hasil.php?id=<?= (int) $p['id_pengajuan'] ?>" target="_blank" rel="noopener">Unduh PDF</a>
                </div>
            <?php endif; ?>

            <?php if ($catatan !== '' && in_array($status, ['revisi', 'ditolak'], true)): ?>
                <div class="kotak-catatan <?= $status === 'ditolak' ? 'tolak' : '' ?>" role="note">
                    <strong>Catatan admin</strong>
                    <p><?= nl2br(e($catatan)) ?></p>
                </div>
            <?php endif; ?>

            <h2 class="bagian">Linimasa Pengajuan</h2>
            <ol class="linimasa-berkas" aria-label="Tahapan status pengajuan">
                <?php foreach ($timeline as $i => $tahap):
                    $ikonTahap = match ($tahap['kelas']) {
                        'selesai'          => ikon('centang'),
                        'revisi', 'tolak'  => ikon('peringatan'),
                        'aktif'            => ikon('file'),
                        default            => (string) ($i + 1),
                    };
                ?>
                    <li class="<?= e($tahap['kelas']) ?>">
                        <span class="titik"><?= $ikonTahap ?></span>
                        <strong><?= e($tahap['judul']) ?></strong>
                        <small><?= e($tahap['desc']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>

            <h2 class="bagian">Data Pengajuan</h2>
            <div class="tinjau-grid">
                <?php foreach ($labelData as $kunci => $label):
                    $nilai = $d[$kunci] ?? '';
                    if (array_key_exists($kunci, $wilayahField) && ($nilai === '' || $nilai === null)) {
                        $nilai = $wilayahField[$kunci];
                    }
                    $tampil = ($nilai === '' || $nilai === null) ? '-' : (string) $nilai;
                    if ($kunci === 'tanggal_lahir' || $kunci === 'tanggal_kematian' || $kunci === 'tanggal_pernikahan') {
                        $tampil = tanggal_id($nilai);
                    } elseif ($kunci === 'keperluan_sktm' && $tampil !== '-') {
                        $daftarKeperluan = (($p['kode_jenis'] ?? '') === 'SK_DOMISILI') ? daftar_keperluan_domisili() : daftar_keperluan_sktm();
                        $tampil = $daftarKeperluan[$nilai] ?? $nilai;
                    } elseif (($kunci === 'penghasilan_bulanan' || $kunci === 'modal') && $tampil !== '-') {
                        $tampil = rupiah($nilai);
                    } elseif ($kunci === 'jumlah_tanggungan' && $tampil !== '-') {
                        $tampil = $nilai . ' orang';
                    }
                    // Sembunyikan field kosong yang tidak relevan untuk jenis berkas ini.
                    if ($tampil === '-' && !in_array($kunci, ['nama','nik'], true)) {
                        continue;
                    }
                ?>
                    <div>
                        <small><?= e($label) ?></small>
                        <strong><?= e($tampil) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <h2 class="bagian">Dokumen Persyaratan</h2>
            <ul class="daftar-dokumen">
                <?php foreach ($dokumenKonfig as $slot => $metaDok):
                    $lampiran = $dokumen[$slot] ?? null;
                    $adaFile = $lampiran && is_file(__DIR__ . '/' . ltrim($lampiran['path'], '/'));
                ?>
                    <li>
                        <div>
                            <span><?= e($metaDok['label'] ?? strtoupper($slot)) ?></span>
                            <?php if ($lampiran): ?>
                                <small><?= e($lampiran['nama_file']) ?> · <?= e(format_ukuran_file((int) $lampiran['ukuran'])) ?> · <?= e(tanggal_id($lampiran['waktu_unggah'])) ?></small>
                            <?php else: ?>
                                <small>Belum diunggah</small>
                            <?php endif; ?>
                        </div>
                        <?php if ($adaFile): ?>
                            <a class="tautan" href="pemberkasan/lampiran.php?id=<?= (int) $lampiran['id_lampiran'] ?>" target="_blank" rel="noopener">Lihat</a>
                        <?php else: ?>
                            <strong class="belum">Belum ada</strong>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <?php if ($status === 'revisi'): ?>
            <section class="kartu-berkas" id="perbaikan">
                <div class="kepala-kartu-berkas">
                    <h2>Perbaiki Pengajuan</h2>
                    <p>Perbarui data yang diminta admin. Jika dokumen juga perlu diganti, unggah dokumen pengganti di bagian bawah. Perbaikan dapat dikirim dengan perubahan data, dokumen, atau keduanya.</p>
                </div>

                <form method="post" action="status_berkas.php?no=<?= urlencode($no) ?>" id="form-revisi" class="form-berkas" data-revisi-data="1">
                    <?= input_csrf() ?>
                    <h3 class="bagian">Data Pengajuan</h3>
                    <div class="grid-2">
                        <?php foreach ($fieldRevisi as $kunci):
                            $nilaiRevisi = (string) ($dataDraftRevisi[$kunci] ?? '');
                            $nilaiAsliRevisi = (string) ($p['data'][$kunci] ?? '');
                            $labelInput = $labelRevisi[$kunci] ?? ucwords(str_replace('_', ' ', $kunci));
                            $labelInput = str_replace(['Nik ', ' Kk', 'Npwp'], ['NIK ', ' KK', 'NPWP'], $labelInput);
                            $required = in_array($kunci, $wajibRevisi, true);
                            $isTextarea = in_array($kunci, $textareaRevisi, true);
                            $opsi = $opsiFormRevisi[$kunci] ?? null;
                            $tipe = in_array($kunci, ['tanggal_lahir', 'tanggal_kematian', 'tanggal_pernikahan'], true) ? 'date'
                                : ($kunci === 'waktu_kematian' ? 'time'
                                : (in_array($kunci, ['modal', 'penghasilan_bulanan', 'jumlah_tanggungan'], true) ? 'number'
                                : (in_array($kunci, ['no_telpon', 'nomor_pelapor'], true) ? 'tel' : 'text')));
                            $kelasLabel = $isTextarea ? 'penuh' : '';
                        ?>
                            <label class="<?= $kelasLabel ?>">
                                <?= e($labelInput) ?>
                                <?php if ($opsi !== null): ?>
                                    <select name="<?= e($kunci) ?>" data-revisi-field="1" data-original="<?= e($nilaiAsliRevisi) ?>" <?= $required ? 'required' : '' ?>>
                                        <option value="">Pilih <?= e(strtolower($labelInput)) ?></option>
                                        <?php foreach ($opsi as $pilihan):
                                            $teksPilihan = $kunci === 'keperluan_sktm'
                                                ? (($p['kode_jenis'] === 'SK_DOMISILI' ? daftar_keperluan_domisili() : daftar_keperluan_sktm())[$pilihan] ?? $pilihan)
                                                : $pilihan;
                                        ?>
                                            <option value="<?= e($pilihan) ?>" <?= $nilaiRevisi === $pilihan ? 'selected' : '' ?>><?= e($teksPilihan) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($isTextarea): ?>
                                    <textarea name="<?= e($kunci) ?>" rows="3" data-revisi-field="1" data-original="<?= e($nilaiAsliRevisi) ?>" <?= $required ? 'required' : '' ?>><?= e($nilaiRevisi) ?></textarea>
                                <?php else: ?>
                                    <input type="<?= e($tipe) ?>" name="<?= e($kunci) ?>" value="<?= e($nilaiRevisi) ?>"
                                        data-revisi-field="1" data-original="<?= e($nilaiAsliRevisi) ?>"
                                        <?= $required ? 'required' : '' ?>
                                        <?= in_array($kunci, ['nik', 'nik_ayah', 'nik_ibu', 'nik_pelapor', 'nik_almarhum', 'nik_calon_pengantin', 'nik_calon_pasangan', 'no_kk', 'no_kk_almarhum'], true) ? 'inputmode="numeric" maxlength="16"' : '' ?>
                                        <?= in_array($kunci, ['rt', 'rw'], true) ? 'inputmode="numeric" maxlength="3"' : '' ?>
                                        <?= $tipe === 'number' ? 'min="0" step="1"' : '' ?>>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <h3 class="bagian">Dokumen Pengganti (jika diminta admin)</h3>
                    <div class="grid-unggah">
                        <?php foreach ($dokumenKonfig as $slot => $metaDok):
                            $baru = $_SESSION['berkas_revisi'][$no][$slot] ?? null;
                        ?>
                            <div class="kotak-unggah">
                                <strong>Unggah <?= e($metaDok['label'] ?? strtoupper($slot)) ?> Pengganti</strong>
                                <div class="dropzone <?= $baru ? 'terisi' : '' ?>"
                                     data-slot="<?= e($slot) ?>" data-ctx="revisi" data-no="<?= e($no) ?>">
                                    <div class="dropzone-isi">
                                        <?php if ($baru): ?>
                                            <strong><?= e($baru['nama_asli']) ?></strong>
                                            <span>Berhasil diunggah · <?= e(format_ukuran_file((int) $baru['ukuran'])) ?></span>
                                        <?php else: ?>
                                            <span class="ikon-plus">+</span>
                                            <strong>Klik atau seret dokumen pengganti</strong>
                                            <span>JPG, PNG, atau PDF · Maksimal 40 MB</span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="<?= e($slot) ?>" accept=".jpg,.jpeg,.png,.pdf" hidden>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
                    <p id="galat-unggah" class="galat" role="alert" hidden></p>

                    <div class="aksi-bawah">
                        <a href="pemberkasan.php" class="btn abu">Batal</a>
                        <button type="submit" name="kirim_perbaikan" value="1" class="btn">Kirim Perbaikan</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <div class="aksi-bawah">
            <a href="pemberkasan.php" class="btn abu">Kembali ke Pemberkasan</a>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>