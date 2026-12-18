<?php
// Bahan bersama fitur Pemberkasan (PRD 9.5–9.12).
require_once __DIR__ . '/../config/koneksi.php';

const STATUS_BERKAS = [
    'diajukan'     => 'Diajukan',
    'diverifikasi' => 'Menunggu',
    'revisi'       => 'Revisi',
    'disetujui'    => 'Disetujui',
    'ditolak'      => 'Ditolak',
];

const KELAS_LENCANA_BERKAS = [
    'diajukan'     => 'info',
    'diverifikasi' => 'pending',
    'revisi'       => 'gagal',
    'disetujui'    => 'berhasil',
    'ditolak'      => 'gagal',
];

// Konfigurasi formulir + dokumen tiap jenis berkas.
// Semua field mengikuti PRD 9.6–9.10 dan template .docx.
function konfig_berkas(string $kode): ?array
{
    $konfig = [
        'SKTM' => [
            'nama'      => 'Surat Keterangan Tidak Mampu',
            'deskripsi' => 'Surat keterangan untuk keperluan pendidikan, kesehatan, atau bantuan lainnya. Diterbitkan oleh kelurahan atau desa setelah berkas diverifikasi.',
            'dokumen'   => [
                'ktp' => ['label' => 'KTP',              'judul' => 'Upload KTP', 'wajib' => true],
                'kk'  => ['label' => 'Kartu Keluarga KK','judul' => 'Upload KK',  'wajib' => true],
            ],
            'field'     => [
                'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
                'pekerjaan', 'no_kk', 'status_perkawinan', 'kewarganegaraan',
                'jalan', 'rt', 'rw', 'keperluan_sktm', 'instansi_tujuan',
            ],
            'field_opsional' => ['penghasilan_bulanan', 'jumlah_tanggungan'], // SKTM-04
        ],
        'SK_DOMISILI' => [
            'nama'      => 'Surat Keterangan Domisili',
            'deskripsi' => 'Surat keterangan domisili untuk keperluan administrasi, pekerjaan, atau kebutuhan lain yang memerlukan bukti tempat tinggal.',
            'dokumen'   => [
                'ktp' => ['label' => 'KTP',              'judul' => 'Upload KTP', 'wajib' => true],
                'kk'  => ['label' => 'Kartu Keluarga KK','judul' => 'Upload KK',  'wajib' => true],
            ],
            'field'     => [
                'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
                'pekerjaan', 'no_kk', 'status_perkawinan', 'kewarganegaraan',
                'jalan', 'rt', 'rw', 'keperluan_sktm', 'instansi_tujuan',
            ],
            'field_opsional' => [],
        ],
        'PENGANTAR_NIKAH' => [
            'nama'      => 'Surat Pengantar Nikah',
            'deskripsi' => 'Surat pengantar dari desa/kelurahan untuk keperluan pendaftaran kehendak nikah di KUA.',
            'dokumen'   => [
                'ktp' => ['label' => 'KTP',              'judul' => 'Upload KTP', 'wajib' => true],
                'kk'  => ['label' => 'Kartu Keluarga KK','judul' => 'Upload KK',  'wajib' => true],
            ],
            'field'     => [
                'nama_calon_pengantin', 'nik_calon_pengantin', 'tempat_lahir', 'tanggal_lahir',
                'jenis_kelamin', 'agama', 'pekerjaan', 'no_kk', 'status_perkawinan', 'kewarganegaraan', 'alamat_lengkap',
                'nama_ayah', 'nik_ayah', 'nama_ibu', 'nik_ibu', 'alamat_orang_tua',
                'nama_calon_pasangan', 'nik_calon_pasangan',
                'tempat_pernikahan', 'nama_kua', 'tanggal_pernikahan',
            ],
            'field_opsional' => [],
        ],
        'PENGANTAR_KEMATIAN' => [
            'nama'      => 'Surat Pengantar Kematian',
            'deskripsi' => 'Surat pengantar dari desa/kelurahan untuk pengurusan pencatatan kematian dan akta kematian.',
            'dokumen'   => [
                'ktp' => ['label' => 'KTP',              'judul' => 'Upload KTP', 'wajib' => true],
                'kk'  => ['label' => 'Kartu Keluarga KK','judul' => 'Upload KK',  'wajib' => true],
            ],
            'field'     => [
                'nama_almarhum', 'nik_almarhum', 'no_kk_almarhum', 'tempat_lahir', 'tanggal_lahir',
                'jenis_kelamin', 'agama', 'pekerjaan', 'kewarganegaraan', 'status_perkawinan', 'alamat_lengkap',
                'hari_kematian', 'tanggal_kematian', 'waktu_kematian', 'tempat_kematian', 'alamat_tempat_kematian',
                'nama_pelapor', 'nik_pelapor', 'hubungan_pelapor', 'nomor_pelapor', 'alamat_pelapor',
            ],
            'field_opsional' => [],
        ],
        'UMKM' => [
            'nama'      => 'Pemberkasan UMKM',
            'deskripsi' => 'Ajukan surat keterangan usaha berdasarkan data pemilik dan kegiatan usaha. Permohonan diperiksa admin sebelum surat diterbitkan.',
            'dokumen'   => [
                'ktp'         => ['label' => 'KTP Pemilik', 'judul' => 'Upload KTP Pemilik', 'wajib' => true],
                'bukti_usaha' => ['label' => 'Bukti Usaha', 'judul' => 'Upload Bukti Usaha', 'wajib' => true],
            ],
            'field'     => ['jalan', 'rt', 'rw', 'no_telpon', 'modal', 'npwp', 'kegiatan_usaha'],
            'field_opsional' => ['npwp'],
        ],
    ];
    return $konfig[$kode] ?? null;
}

function daftar_agama(): array
{
    return ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
}

function daftar_status_kawin(): array
{
    return ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
}

function daftar_jenis_kelamin(): array
{
    return ['Laki-laki', 'Perempuan'];
}

function daftar_keperluan_sktm(): array
{
    return [
        'Pendidikan (beasiswa / bantuan sekolah)'    => 'Pendidikan',
        'Kesehatan (keringanan biaya rumah sakit)'   => 'Kesehatan',
        'Bantuan sosial / BLT'                       => 'Bantuan sosial',
        'Administrasi kependudukan'                  => 'Administrasi kependudukan',
        'Lainnya'                                    => 'Keperluan lainnya',
    ];
}

function daftar_keperluan_domisili(): array
{
    return [
        'Administrasi kependudukan'                  => 'Administrasi kependudukan',
        'Persyaratan melamar pekerjaan'              => 'Melamar pekerjaan',
        'Persyaratan sekolah / pendidikan'           => 'Pendidikan',
        'Persyaratan usaha / perbankan'              => 'Usaha / perbankan',
        'Lainnya'                                    => 'Keperluan lainnya',
    ];
}

// Konfigurasi wilayah/pejabat simulasi (PRD SKTM-05). Bisa dipindah ke tabel admin.
function wilayah_simulasi(): array
{
    return [
        'kabupaten'         => 'XYZ',
        'kecamatan'         => 'Kota',
        'jenis_wilayah'     => 'Desa',
        'nama_desa'         => 'Sora',
        'alamat_balai_desa' => 'Jl. Sunan Muria No. 12, Balai Desa Sora',
        'nama_rw'           => 'H. Sutrisno',
        'nama_rt'           => 'Ahmad Fauzi',
    ];
}

function format_ukuran_file(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    }
    return $bytes . ' B';
}

function kelas_status_berkas(string $status): string
{
    return KELAS_LENCANA_BERKAS[$status] ?? 'info';
}

// Folder unggah privat. Bisa subfolder (mis. 'tmp', 'pengajuan/5').
function direktori_berkas(string $sub = ''): string
{
    $dasar = dirname(__DIR__) . '/uploads/berkas';
    $tujuan = $sub === '' ? $dasar : $dasar . '/' . trim($sub, '/');
    if (!is_dir($tujuan)) {
        @mkdir($tujuan, 0775, true);
    }
    // Pastikan folder dasar dan setiap subfolder punya .htaccess
    $ht = $dasar . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Options -Indexes\nRequire all denied\n");
    }
    return $tujuan;
}

// Simpan file dari $_FILES ke folder tmp. Mengembalikan meta atau melempar exception.
function simpan_upload_berkas(array $file, string $slot): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Berkas gagal diunggah. Coba lagi.');
    }
    $maks = 40 * 1024 * 1024;
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maks) {
        throw new RuntimeException('Ukuran berkas maksimal 40 MB.');
    }
    $namaAsli = (string) ($file['name'] ?? 'berkas');
    $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
        throw new RuntimeException('Format berkas harus JPG, PNG, atau PDF.');
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($fi, $file['tmp_name']);
        finfo_close($fi);
        if ($mime !== '' && !in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
            throw new RuntimeException('Isi berkas tidak dikenali sebagai gambar/PDF.');
        }
    }
    $folder = direktori_berkas('tmp');
    $token = $slot . '_' . date('ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $token)) {
        throw new RuntimeException('Gagal menyimpan berkas sementara.');
    }
    return [
        'slot'      => $slot,
        'token'     => $token,
        'nama_asli' => $namaAsli,
        'ukuran'    => (int) $file['size'],
        'ext'       => $ext,
        'mime'      => $mime,
    ];
}

// Pindahkan file dari tmp ke folder final pengajuan.
function pindahkan_berkas(array $meta, int $idPengajuan, string $slot): array
{
    $asal = direktori_berkas('tmp') . '/' . $meta['token'];
    $dirFinal = direktori_berkas('pengajuan/' . $idPengajuan);
    $namaFile = $slot . '-' . bin2hex(random_bytes(8)) . '.' . $meta['ext'];
    $tujuan = $dirFinal . '/' . $namaFile;
    if (!is_file($asal) || !@rename($asal, $tujuan)) {
        throw new RuntimeException('Berkas sementara tidak ditemukan. Unggah ulang.');
    }
    return [
        'slot'      => $slot,
        'nama_file' => $meta['nama_asli'],
        'path'      => 'uploads/berkas/pengajuan/' . $idPengajuan . '/' . $namaFile,
        'tipe_file' => $meta['mime'] ?? '',
        'ukuran'    => $meta['ukuran'],
    ];
}

// Nomor pengajuan atomik: SORA-BRK-0001 (pakai auto-increment + update).
function sisipkan_pengajuan(PDO $db, int $idPengguna, int $idJenis, array $dataForm): array
{
    $db->prepare("INSERT INTO pengajuan_berkas (id_pengguna, id_jenis, nomor_pengajuan, status, data_form)
                  VALUES (?, ?, ?, 'diajukan', ?)")
       ->execute([
           $idPengguna,
           $idJenis,
           'TEMP-' . bin2hex(random_bytes(6)),
           json_encode($dataForm, JSON_UNESCAPED_UNICODE),
       ]);
    $id = (int) $db->lastInsertId();
    $nomor = 'SORA-BRK-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    $db->prepare('UPDATE pengajuan_berkas SET nomor_pengajuan = ? WHERE id_pengajuan = ?')
       ->execute([$nomor, $id]);
    return ['id' => $id, 'nomor' => $nomor];
}

function ambil_pengajuan(PDO $db, string $nomor, ?int $idPengguna = null): ?array
{
    $sql = "SELECT p.*, j.kode_jenis, j.nama_berkas, j.deskripsi
            FROM pengajuan_berkas p JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
            WHERE p.nomor_pengajuan = ?";
    $nilai = [$nomor];
    if ($idPengguna !== null) {
        $sql .= ' AND p.id_pengguna = ?';
        $nilai[] = $idPengguna;
    }
    $st = $db->prepare($sql);
    $st->execute($nilai);
    $p = $st->fetch();
    if (!$p) {
        return null;
    }
    $p['data'] = json_decode($p['data_form'] ?? '{}', true) ?: [];

    $dok = $db->prepare('SELECT * FROM pengajuan_lampiran WHERE id_pengajuan = ?');
    $dok->execute([$p['id_pengajuan']]);
    $p['lampiran'] = [];
    foreach ($dok->fetchAll() as $l) {
        $p['lampiran'][$l['nama_dokumen']] = $l;
    }
    return $p;
}

function id_jenis_berkas(PDO $db, string $kode): ?int
{
    $st = $db->prepare('SELECT id_jenis FROM jenis_berkas WHERE kode_jenis = ?');
    $st->execute([$kode]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}

// Linimasa status sesuai screenshot (4 langkah).
function linimasa_berkas(string $status): array
{
    $langkah = [
        ['judul' => 'Berkas Diajukan',    'desc' => 'Berkas dan dokumen persyaratan terkirim'],
        ['judul' => 'Diverifikasi admin', 'desc' => 'Admin sedang memeriksa kelengkapan berkas dan syarat'],
        ['judul' => 'Tinjau admin',       'desc' => 'Admin akan meninjau menyetujui, menolak, atau akan merevisi'],
        ['judul' => 'Dokumen tersedia',   'desc' => 'Tersedia setelah disetujui'],
    ];
    $keadaan = match ($status) {
        'diajukan'     => ['aktif', 'mati',   'mati',   'mati'],
        'diverifikasi' => ['selesai', 'aktif', 'mati',   'mati'],
        'revisi'       => ['selesai', 'selesai', 'revisi', 'mati'],
        'disetujui'    => ['selesai', 'selesai', 'selesai', 'selesai'],
        'ditolak'      => ['selesai', 'selesai', 'tolak', 'mati'],
        default        => ['mati', 'mati', 'mati', 'mati'],
    };
    foreach ($langkah as $i => &$l) {
        $l['kelas'] = $keadaan[$i];
    }
    return $langkah;
}