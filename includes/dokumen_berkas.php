<?php
// Pembuatan dokumen hasil Pemberkasan (PDF) mengikuti template .docx di folder Dokumen_output.
// Memakai PdfDokumen native SORA (tanpa library PDF eksternal).
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/berkas.php';

function direktori_hasil_berkas(): string
{
    $folder = dirname(__DIR__) . '/dokumen_hasil';
    if (!is_dir($folder)) {
        @mkdir($folder, 0775, true);
    }
    $ht = $folder . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Options -Indexes\nRequire all denied\n");
    }
    return $folder;
}

/** Nomor surat otomatis mengikuti jenis berkas. */
function nomor_surat_berkas(string $kode, int $idPengajuan): string
{
    $singkatan = [
        'SKTM'              => 'SORA-SKTM',
        'SK_DOMISILI'       => 'SORA-DOM',
        'UMKM'              => 'SORA-NIB',
        'PENGANTAR_NIKAH'   => 'SORA-NIKAH',
        'PENGANTAR_KEMATIAN'=> 'SORA-KEMATIAN',
    ][$kode] ?? 'SORA-BRK';
    return $singkatan . '-' . date('Y') . '-' . str_pad((string) $idPengajuan, 5, '0', STR_PAD_LEFT);
}

/** Nilai pengganti placeholder template (.docx). */
function nilai_template_berkas(array $p, string $nomorSurat): array
{
    $d = $p['data'] ?? [];
    $w = wilayah_simulasi();
    $tanggalTerbit = !empty($p['tanggal_selesai']) ? $p['tanggal_selesai'] : date('Y-m-d H:i:s');
    $keperluan = (string) ($d['keperluan_sktm'] ?? '-');
    $keperluanPendek = daftar_keperluan_sktm()[$keperluan] ?? $keperluan;

    $nilai = [
        'nomor_surat'       => $nomorSurat,
        'rt'                => $d['rt'] ?? '-',
        'rw'                => $d['rw'] ?? '-',
        'nama_desa'         => $d['desa'] ?? $w['nama_desa'],
        'jenis_wilayah'     => $w['jenis_wilayah'],
        'kecamatan'         => $d['kecamatan'] ?? $w['kecamatan'],
        'kabupaten'         => $d['kabupaten'] ?? $w['kabupaten'],
        'nama'              => $d['nama'] ?? '-',
        'nik'               => $d['nik'] ?? '-',
        'tempat_lahir'      => $d['tempat_lahir'] ?? '-',
        'tanggal_lahir'     => !empty($d['tanggal_lahir']) ? tanggal_id($d['tanggal_lahir']) : '-',
        'jenis_kelamin'     => $d['jenis_kelamin'] ?? '-',
        'Jenis_kelamin'     => $d['jenis_kelamin'] ?? '-',
        'agama'             => $d['agama'] ?? '-',
        'pekerjaan'         => $d['pekerjaan'] ?? '-',
        'no_kk'             => $d['no_kk'] ?? '-',
        'kewarganegaraan'   => $d['kewarganegaraan'] ?? '-',
        'status'            => $d['status_perkawinan'] ?? '-',
        'jalan'             => $d['jalan'] ?? '-',
        'keperluan_sktm'    => $keperluanPendek,
        'nama_rw'           => $w['nama_rw'],
        'nama_rt'           => $w['nama_rt'],
        'Disi Melalui alamat Balai Desa' => preg_replace('/^Jl\.?\s*/i', '', (string) $w['alamat_balai_desa']),
        'alamat_balai_desa' => '',
        'tanggal_penerbitan'=> tanggal_id($tanggalTerbit),
        'Tanggal _penerbitan' => tanggal_id($tanggalTerbit),
        'nama_kepala_desa'  => 'Kepala Desa ' . ($d['desa'] ?? $w['nama_desa']),
    ];

    // Placeholder tambahan untuk template lain. Field belum tersedia di formulir -> "-".
    $tambahan = [
        'no_ktp', 'no_telpon', 'modal', 'npwp', 'kegiatab_usaha', 'tanggal_penetapan',
        'nama_almahrum', 'nik_almahrum', 'no_kk_almarhum', 'alamat_lengkap',
        'hari_kematian', 'tanggal_kematian', 'waktu_kematian', 'tempat_kematian',
        'alamat_tempat_kematian', 'nama_pelapor', 'nik_pelapor', 'hubungan_pelapor',
        'nomor_pelapor', 'alamat_pelapor', 'nama_calon_pengantin', 'nik_calon_pengantin',
        'nama_ayah', 'nik_ayah', 'nama_ibu', 'nik_ibu', 'alamat_orang_tua', 'nama_calon_pasangan',
        'nik_calon_pasangan', 'tempat_pernikahan', 'nama_kua', 'tanggal_pernikahan',
    ];
    foreach ($tambahan as $kunci) {
        if (!array_key_exists($kunci, $nilai) || $nilai[$kunci] === '' || $nilai[$kunci] === '-') {
            $nilai[$kunci] = $d[$kunci] ?? '-';
        }
    }
    // Normalisasi khusus surat UMKM (template lama memakai typo kegiatab_usaha).
    $nilai['no_ktp'] = (string) ($d['no_ktp'] ?? $nilai['nik']);
    $nilai['no_telpon'] = (string) ($d['no_telpon'] ?? $d['nomor_telepon'] ?? '-');
    $nilai['npwp'] = trim((string) ($d['npwp'] ?? '')) !== '' ? trim((string) $d['npwp']) : '-';
    $nilai['kegiatab_usaha'] = (string) ($d['kegiatan_usaha'] ?? $d['kegiatab_usaha'] ?? '-');
    $nilai['modal'] = is_numeric($d['modal'] ?? null) ? rupiah($d['modal']) : (string) ($d['modal'] ?? '-');
    $nilai['tanggal_penetapan'] = !empty($d['tanggal_penetapan'])
        ? tanggal_id((string) $d['tanggal_penetapan'])
        : tanggal_id($tanggalTerbit);

    // Format tanggal khusus untuk template kematian/nikah.
    foreach (['tanggal_kematian', 'tanggal_pernikahan', 'tanggal_penetapan'] as $kTanggal) {
        if (!empty($d[$kTanggal])) {
            $nilai[$kTanggal] = tanggal_id((string) $d[$kTanggal]);
        }
    }
    // Default identitas calon pengantin dari pemohon.
    if (($nilai['nama_calon_pengantin'] ?? '-') === '-') $nilai['nama_calon_pengantin'] = $nilai['nama'];
    if (($nilai['nik_calon_pengantin'] ?? '-') === '-') $nilai['nik_calon_pengantin'] = $nilai['nik'];
    return $nilai;
}

function ganti_placeholder_berkas(string $teks, array $nilai): string
{
    return preg_replace_callback('/\{([^}]+)\}/', static function (array $m) use ($nilai): string {
        $kunci = trim($m[1]);
        return array_key_exists($kunci, $nilai) ? (string) $nilai[$kunci] : $m[0];
    }, $teks) ?? $teks;
}

/** Susunan isi surat per jenis berkas (diambil dari template .docx). */
function template_berkas(string $kode): array
{
    $umum = [
        'nomor' => 'Nomor : {nomor_surat} /RT. {rt}/ XI /2026',
        'pembuka' => 'Yang bertanda tangan di bawah ini KETUA RT {rw} RW. {rw} Desa {nama_desa} dengan ini menerangkan bahwa :',
        'Umum' => [
            ['Nama', '{nama}'],
            ['Tempat Tanggal Lahir', '{tempat_lahir}, {tanggal_lahir}'],
            ['Agama', '{agama}'],
            ['Pekerjaan', '{pekerjaan}'],
            ['No. KK', '{no_kk}'],
            ['No. KTP', '{nik}'],
            ['Kewarganegaraan', '{kewarganegaraan}'],
            ['Status Perkawinan', '{status}'],
            ['Alamat Tempat Tinggal', '{jalan}, RT {rt}/RW {rw}, {jenis_wilayah} {nama_desa}, Kec. {kecamatan}, Kab. {kabupaten}'],
        ],
        'penutupUmum' => 'Demikian surat keterangan ini kami buat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.',
        'ttd' => ['{nama_desa}, {tanggal_penerbitan}', 'Mengetahui Ketua RW. …', 'Ketua RT. …', '{nama_rw}', '{nama_rt}'],
    ];

    $templat = [
        'SKTM' => [
            'judul' => 'SURAT KETERANGAN TIDAK MAMPU',
            'nomor' => $umum['nomor'],
            'pembuka' => $umum['pembuka'],
            'bidang' => [
                ['Nama', '{nama}'],
                ['Tempat Tanggal Lahir', '{tempat_lahir}, {tanggal_lahir}'],
                ['Jenis Kelamin', '{Jenis_kelamin}'],
                ['Agama', '{agama}'],
                ['Pekerjaan', '{pekerjaan}'],
                ['No. KK', '{no_kk}'],
                ['No. KTP', '{nik}'],
                ['Kewarganegaraan', '{kewarganegaraan}'],
                ['Status Perkawinan', '{status}'],
                ['Alamat Tempat Tinggal', '{jalan}, RT {rt}/RW {rw}, {jenis_wilayah} {nama_desa}, Kec. {kecamatan}, Kab. {kabupaten}'],
            ],
            'paragraf' => [
                'Adalah bernar-benar penduduk asli Desa {nama_desa} Kecamatan {kecamatan} dan nama seperti data di atas adalah benar tergolong penduduk TIDAK MAMPU.',
                '“Surat keterangan ini digunakan untuk mendapatkan {keperluan_sktm}”',
            ],
            'penutup' => $umum['penutupUmum'],
            'ttd' => $umum['ttd'],
        ],
        'SK_DOMISILI' => [
            'judul' => 'SURAT KETERANGAN DOMISILI',
            'nomor' => $umum['nomor'],
            'pembuka' => $umum['pembuka'],
            'bidang' => $umum['Umum'],
            'paragraf' => [
                'Nama tersebut adalah salah seorang warga kami yang beralamat/berdomisili di alamat tersebut di atas.',
                'Surat keterangan ini akan dipergunakan untuk {keperluan_sktm}.',
            ],
            'penutup' => $umum['penutupUmum'],
            'ttd' => $umum['ttd'],
        ],
        'UMKM' => [
            'judul' => 'SURAT KETERANGAN NIB UMKM',
            'nomor' => 'Nomor : {nomor_surat}',
            'pembuka' => 'Berdasarkan Undang-Undang Nomor 11 Tahun 2020 tentang Cipta Kerja, Pemerintah Republik Indonesia menertibkan Nomor Induk Berusaha (NIB) kepada :',
            'bidang' => [
                ['Nama', '{nama}'],
                ['Nomor KTP', '{no_ktp}'],
                ['Alamat', '{jalan}, RT {rt}/RW {rw}, {jenis_wilayah} {nama_desa}, Kec. {kecamatan}, Kab. {kabupaten}'],
                ['Nomor Telepon', '{no_telpon}'],
                ['Jumlah Modal Usaha', '{modal}'],
                ['NPWP', '{npwp}'],
                ['Kegiatan Usaha', '{kegiatab_usaha}'],
            ],
            'paragraf' => [
                'NIB merupakan identitas Pelaku Usaha dalam rangka pelaksanaan kegiatan berusaha dan berlaku selama menjalankan kegiatan usaha sesuai ketentuan peraturan perundang-undangan.',
                'NIB adalah bukti Pendaftaran Penanaman Modal/Berusaha yang sekaligus merupakan pengesahan Tanda Daftar Perusahaan.',
            ],
            'penutup' => 'Ditetapkan tanggal {tanggal_penetapan}. Dokumen ini dikeluarkan dari sistem simulasi SORA atas dasar data pelaku usaha.',
            'ttd' => ['{nama_desa}, {tanggal_penerbitan}', 'Kepala Desa {nama_desa}', '{nama_kepala_desa}'],
        ],
        'PENGANTAR_KEMATIAN' => [
            'judul' => 'SURAT PENGANTAR KEMATIAN',
            'nomor' => 'Nomor : {nomor_surat}',
            'pembuka' => 'Yang bertanda tangan di bawah ini, Kepala Desa {nama_desa}, Kecamatan {kecamatan}, Kabupaten {kabupaten}, menerangkan bahwa berdasarkan laporan dari pihak keluarga:',
            'bidang' => [
                ['Nama Almarhum/Almarhumah', '{nama_almahrum}'],
                ['NIK', '{nik_almahrum}'],
                ['Nomor KK', '{no_kk_almarhum}'],
                ['Tempat Tanggal Lahir', '{tempat_lahir}, {tanggal_lahir}'],
                ['Jenis Kelamin', '{jenis_kelamin}'],
                ['Agama', '{agama}'],
                ['Pekerjaan', '{pekerjaan}'],
                ['Kewarganegaraan', '{kewarganegaraan}'],
                ['Status Perkawinan', '{status}'],
                ['Alamat', '{alamat_lengkap}'],
                ['Hari Kematian', '{hari_kematian}'],
                ['Tanggal Kematian', '{tanggal_kematian}'],
                ['Waktu Kematian', '{waktu_kematian}'],
                ['Tempat Meninggal', '{tempat_kematian}'],
                ['Alamat Tempat Meninggal', '{alamat_tempat_kematian}'],
                ['Nama Pelapor', '{nama_pelapor}'],
                ['NIK Pelapor', '{nik_pelapor}'],
                ['Hubungan dengan Almarhum', '{hubungan_pelapor}'],
                ['Nomor Telepon', '{nomor_pelapor}'],
                ['Alamat Pelapor', '{alamat_pelapor}'],
            ],
            'paragraf' => [
                'Berdasarkan laporan dan dokumen pendukung yang disampaikan oleh pihak keluarga, benar telah dilaporkan peristiwa kematian atas nama {nama_almahrum} pada tanggal {tanggal_kematian} di {tempat_kematian}.',
                'Surat pengantar ini diterbitkan untuk membantu pihak keluarga dalam mengurus pencatatan peristiwa kematian dan penerbitan Akta Kematian pada instansi yang berwenang.',
            ],
            'penutup' => 'Demikian surat pengantar ini dibuat berdasarkan keterangan dan dokumen pendukung yang disampaikan untuk dipergunakan sebagaimana mestinya.',
            'ttd' => ['{nama_desa}, {tanggal_penerbitan}', 'Kepala Desa {nama_desa}', '{nama_kepala_desa}'],
        ],
        'PENGANTAR_NIKAH' => [
            'judul' => 'SURAT PENGANTAR PERNIKAHAN',
            'nomor' => 'Nomor : {nomor_surat}',
            'pembuka' => 'Yang bertanda tangan di bawah ini, Kepala Desa {nama_desa}, Kecamatan {kecamatan}, Kabupaten {kabupaten}, menerangkan bahwa:',
            'bidang' => [
                ['Nama Calon Pengantin', '{nama_calon_pengantin}'],
                ['NIK', '{nik_calon_pengantin}'],
                ['Tempat Tanggal Lahir', '{tempat_lahir}, {tanggal_lahir}'],
                ['Jenis Kelamin', '{jenis_kelamin}'],
                ['Agama', '{agama}'],
                ['Pekerjaan', '{pekerjaan}'],
                ['No. KK', '{no_kk}'],
                ['No. KTP', '{nik}'],
                ['Kewarganegaraan', '{kewarganegaraan}'],
                ['Status Perkawinan', '{status}'],
                ['Alamat', '{alamat_lengkap}'],
                ['Nama Ayah', '{nama_ayah}'],
                ['NIK Ayah', '{nik_ayah}'],
                ['Nama Ibu', '{nama_ibu}'],
                ['NIK Ibu', '{nik_ibu}'],
                ['Alamat Orang Tua', '{alamat_orang_tua}'],
                ['Nama Calon Pasangan', '{nama_calon_pasangan}'],
                ['NIK Calon Pasangan', '{nik_calon_pasangan}'],
                ['Tempat Pelaksanaan Pernikahan', '{tempat_pernikahan}'],
                ['KUA Tujuan', '{nama_kua}'],
                ['Rencana Tanggal Pernikahan', '{tanggal_pernikahan}'],
            ],
            'paragraf' => [
                'Berdasarkan data dan keterangan yang disampaikan, yang bersangkutan merupakan penduduk Desa {nama_desa} dan mengajukan permohonan pengantar pernikahan untuk keperluan pendaftaran kehendak nikah pada Kantor Urusan Agama (KUA) {nama_kua}.',
            ],
            'penutup' => 'Demikian surat pengantar ini dibuat untuk dipergunakan sebagaimana mestinya.',
            'ttd' => ['{nama_desa}, {tanggal_penerbitan}', 'Kepala Desa {nama_desa}', '{nama_kepala_desa}'],
        ],
    ];

    return $templat[$kode] ?? $templat['SKTM'];
}

/** Buat isi PDF untuk satu pengajuan yang sudah disetujui. */
function buat_pdf_hasil_berkas(array $p, string $nomorSurat): string
{
    $kode = (string) ($p['kode_jenis'] ?? 'SKTM');
    $t = template_berkas($kode);
    $nilai = nilai_template_berkas($p, $nomorSurat);

    $hitam = PdfDokumen::warna('#000000');
    $abu = PdfDokumen::warna('#707a8a');

    $pdf = new PdfDokumen();
    // Margin 1 inci (1440 twips) seperti template .docx.
    $kiri = 96.0;
    $kanan = PdfDokumen::LEBAR_CSS - 96.0;
    $lebar = $kanan - $kiri;
    $tengah = PdfDokumen::LEBAR_CSS / 2;

    // ------------------------------------------------------------------
    // Kop surat: tabel dua kolom dengan garis bawah (sama seperti .docx)
    // ------------------------------------------------------------------
    $pembagi = $kiri + 140.0;
    $tengahKiri = ($kiri + $pembagi) / 2;
    $tengahKanan = ($pembagi + $kanan) / 2;
    $logo = dirname(__DIR__) . '/assets/img/logo.png';
    $lebarLogo = 104.0;
    $tinggiLogo = $lebarLogo * 67 / 265;
    $pdf->gambar($logo, $tengahKiri - $lebarLogo / 2, 52.0, $lebarLogo, $tinggiLogo);
    $pdf->teks($tengahKanan, 64.0, 'PEMERINTAH KABUPATEN XYZ', 'bold', 24, $hitam, 'tengah');
    $kepalaKecil = [
        'KECAMATAN ' . $nilai['kecamatan'],
        'Jl. ' . $nilai['Disi Melalui alamat Balai Desa'],
        $nilai['jenis_wilayah'] . ' ' . $nilai['nama_desa'],
        'RT ' . $nilai['rt'] . ', RW ' . $nilai['rw'],
        $nilai['alamat_balai_desa'],
    ];
    foreach ($kepalaKecil as $i => $baris) {
        if ($baris !== '') {
            $pdf->teks($tengahKanan, 88.0 + $i * 18.0, $baris, 'regular', 13, $hitam, 'tengah');
        }
    }
    $pdf->garis($kiri, 176.0, $kanan, 176.0, $hitam, 1.5);

    // ------------------------------------------------------------------
    // Judul, nomor, dan isi
    // ------------------------------------------------------------------
    $ukuran = 14.0;
    $lh = 20.0;
    $pdf->teks($tengah, 216.0, ganti_placeholder_berkas($t['judul'], $nilai), 'bold', 21, $hitam, 'tengah');
    $pdf->teks($tengah, 242.0, ganti_placeholder_berkas($t['nomor'], $nilai), 'regular', $ukuran, $hitam, 'tengah');

    $tulis = static function (string $teks, float $yAwal, string $font = 'regular')
        use ($pdf, $kiri, $lebar, $lh, $ukuran, $hitam, $nilai): float {
        $baris = $pdf->bungkus(ganti_placeholder_berkas($teks, $nilai), $font, $ukuran, $lebar);
        return $pdf->teksBaris($kiri, $yAwal, $lh, $baris, $font, $ukuran, $hitam) + 6.0;
    };

    $y = 280.0;
    $y = $tulis($t['pembuka'], $y) + 12.0;

    // Baris data memakai tiga kolom: label, titik dua, nilai tebal.
    $xTitik = $kiri + 190.0;
    $xNilai = $kiri + 210.0;
    foreach ($t['bidang'] as [$label, $placeholder]) {
        $nilaiBaris = $pdf->bungkus(ganti_placeholder_berkas($placeholder, $nilai), 'bold', $ukuran, $kanan - $xNilai);
        $tinggi = max(24.0, count($nilaiBaris) * $lh + 4.0);
        $dasar = $pdf->dasarBaris($y, $tinggi, $ukuran, 'regular');
        $pdf->teks($kiri, $dasar, $label, 'regular', $ukuran, $hitam);
        $pdf->teks($xTitik, $dasar, ':', 'regular', $ukuran, $hitam);
        foreach ($nilaiBaris as $i => $barisNilai) {
            $pdf->teks($xNilai, $dasar + $i * $lh, $barisNilai, 'bold', $ukuran, $hitam);
        }
        $y += $tinggi + (count($nilaiBaris) > 1 ? 8.0 : 2.0);
    }

    $y += 16.0;
    foreach ($t['paragraf'] as $par) {
        $y = $tulis($par, $y, 'bold') + 10.0;
    }
    $y = $tulis($t['penutup'], $y) + 18.0;

    // ------------------------------------------------------------------
    // Tanda tangan: "No :"/"Tanggal :" di kiri, tempat+tanggal di kanan,
    // lalu pejabat kiri (RW) dan kanan (RT) seperti template.
    // ------------------------------------------------------------------
    $ttd = array_map(static fn(string $s): string => ganti_placeholder_berkas($s, $nilai), $t['ttd']);
    $yTtd = max(860.0, min($y + 24.0, 880.0));
    if (count($ttd) >= 5) {
        $pdf->teks($kiri, $yTtd, 'No', 'regular', $ukuran, $hitam);
        $pdf->teks($kiri + 70.0, $yTtd, ':', 'regular', $ukuran, $hitam);
        $pdf->teks($kiri, $yTtd + 24.0, 'Tanggal', 'regular', $ukuran, $hitam);
        $pdf->teks($kiri + 70.0, $yTtd + 24.0, ':', 'regular', $ukuran, $hitam);
        $pdf->teks($kiri + 430.0, $yTtd + 24.0, $ttd[0], 'regular', $ukuran, $hitam, 'tengah');
        $pdf->teks($kiri + 170.0, $yTtd + 58.0, $ttd[1], 'regular', $ukuran, $hitam, 'tengah');
        $pdf->teks($kiri + 430.0, $yTtd + 58.0, $ttd[2], 'regular', $ukuran, $hitam, 'tengah');
        $pdf->teks($kiri + 170.0, $yTtd + 112.0, $ttd[3], 'bold', $ukuran, $hitam, 'tengah');
        $pdf->teks($kiri + 430.0, $yTtd + 112.0, $ttd[4], 'bold', $ukuran, $hitam, 'tengah');
    } else {
        foreach ($ttd as $i => $baris) {
            $pdf->teks($kanan, $yTtd + $i * 28.0, $baris, $i === count($ttd) - 1 ? 'bold' : 'regular', $ukuran, $hitam, 'kanan');
        }
    }

    $banner = 'DOKUMEN SIMULASI SORA — BUKAN DOKUMEN RESMI DAN TIDAK DAPAT DIGUNAKAN SEBAGAI PENGGANTI DOKUMEN RESMI.';
    $pdf->teksBaris($tengah, 1022.0, 22.0, $pdf->bungkus($banner, 'bold', 13, $lebar), 'bold', 13, $abu, 'tengah');

    return $pdf->buat();
}

/** Simpan PDF hasil dan catat path-nya di database. */
function simpan_pdf_hasil_berkas(PDO $db, array $p, string $nomorSurat): string
{
    $pdf = buat_pdf_hasil_berkas($p, $nomorSurat);
    $folder = direktori_hasil_berkas();
    $id = (int) ($p['id_pengajuan'] ?? 0);
    $namaFile = 'hasil-' . $id . '-' . bin2hex(random_bytes(6)) . '.pdf';
    $pathRelatif = 'dokumen_hasil/' . $namaFile;
    if (@file_put_contents($folder . '/' . $namaFile, $pdf) === false) {
        throw new RuntimeException('Gagal menyimpan dokumen hasil.');
    }
    $db->prepare('UPDATE pengajuan_berkas SET file_hasil_path = ? WHERE id_pengajuan = ?')
       ->execute([$pathRelatif, $id]);
    return $pathRelatif;
}

function hapus_pdf_hasil_berkas(?string $path): void
{
    if (!$path) {
        return;
    }
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    if (is_file($file)) {
        @unlink($file);
    }
}
