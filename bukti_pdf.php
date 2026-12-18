<?php
// Unduh bukti bayar sebagai PDF A4. Tata letak mengikuti tampilan "Cetak halaman"
// (bukti.php): font Plus Jakarta Sans, banner simulasi, kartu bukti, rincian,
// kotak catatan, serta kepala/kaki halaman seperti cetak browser.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';
require_once __DIR__ . '/includes/pdf.php';

$saya = wajib_login();
$db = db();
$kode = (string) ($_GET['kode'] ?? '');

$st = $db->prepare("SELECT p.kode_transaksi, p.metode_bayar, p.jumlah_bayar, p.waktu_bayar,
                           b.nomor_bukti, b.kode_verifikasi, t.nomor_tagihan
                    FROM pembayaran p
                    JOIN bukti_bayar b ON b.id_pembayaran = p.id_pembayaran
                    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
                    WHERE p.kode_transaksi = ? AND p.id_pengguna = ? AND p.status = 'berhasil'");
$st->execute([$kode, $saya['id']]);
$b = $st->fetch();
if (!$b) {
    http_response_code(404);
    exit('Bukti bayar tidak ditemukan.');
}
$t = ambil_tagihan($db, $b['nomor_tagihan']);

// ---------------------------------------------------------------------------
// Teks yang sama dengan bukti.php
// ---------------------------------------------------------------------------
$sub = 'Bukti pembayaran ' . $t['nama_modul'] . '. Simpan kode verifikasi untuk memeriksa keaslian bukti ini.';
$banner = 'Mode simulasi. Pembayaran memakai Midtrans sandbox. Tidak ada uang sungguhan yang berpindah, dan semua tagihan serta nominal bersifat fiktif.';
if ($t['kode_modul'] === 'PKB') {
    $aliran = 'Aliran dana: pokok PKB ke provinsi, opsen ke kas daerah kabupaten/kota (pendapatan pajak daerah), dan SWDKLLJ ke Jasa Raharja.';
} elseif ($t['kode_modul'] === 'ETILANG') {
    $aliran = 'Aliran dana: Kas Negara sebagai PNBP, dibagi menurut PER-2/PB/2026. Bukan pendapatan APBD.';
} elseif ($t['kode_modul'] === 'BPJS') {
    $aliran = 'Aliran dana: dana jaminan sosial (pusat). Bukan pendapatan APBD.';
} else {
    $aliran = 'Aliran dana: kas daerah kabupaten, menjadi pendapatan APBD.';
}
$kotakTeks = $aliran . ' Dokumen ini dibuat dari transaksi Midtrans sandbox dan tidak berlaku sebagai bukti pembayaran yang sah.';

$detail = [
    ['Nomor bukti', $b['nomor_bukti']],
    ['Kode verifikasi', $b['kode_verifikasi']],
    ['Waktu bayar', tanggal_id($b['waktu_bayar'], true)],
    ['Metode', METODE[$b['metode_bayar']][0] ?? $b['metode_bayar']],
    ['Kode transaksi', $b['kode_transaksi']],
    ['Pembayar', $saya['nama'] . ' · NIK ' . $saya['nik']],
];

// ---------------------------------------------------------------------------
// Warna (sama dengan tagihan.css)
// ---------------------------------------------------------------------------
$hitam       = PdfDokumen::warna('#000000');
$teksSub     = PdfDokumen::warna('#222222');
$abu         = PdfDokumen::warna('#707a8a');
$nilaiSpan   = PdfDokumen::warna('#444444');
$biru        = PdfDokumen::warna('#0788ff');
$biruMuda    = PdfDokumen::warna('#e3f1ff');
$bannerBg    = PdfDokumen::warna('#fff3cd');
$bannerTepi  = PdfDokumen::warna('#e8c766');
$bannerTeks  = PdfDokumen::warna('#5c3a00');
$garis       = PdfDokumen::warna('#dfe3ea');
$kotakBg     = PdfDokumen::warna('#f1f4f6');
$kepala      = PdfDokumen::warna('#1a1a1a');

$pdf = new PdfDokumen();

// Geometri halaman (CSS px; A4 = 793,7 x 1122,52 px pada 96 dpi).
$kiri  = 61.8;
$lebar = 670.1;
$kanan = $kiri + $lebar;
$atas  = 64.0;
$batasBawah = 1084.0; // batas area isi A4 dengan margin cetak 10 mm (footer di bawahnya)

$lhNormal = static fn(float $ukuran): float => $ukuran * 1.264;

// ---------------------------------------------------------------------------
// Susun daftar blok (tinggi dihitung seperti CSS) lalu paginasikan
// ---------------------------------------------------------------------------
$blok = [];

// h1 "Bukti Bayar"
$blok[] = ['tipe' => 'h1', 'jarak' => 0.0, 'tinggi' => $lhNormal(34)];

// Sub judul (maks 640px)
$barisSub = $pdf->bungkus($sub, 'bold', 13, 640);
$blok[] = ['tipe' => 'sub', 'jarak' => 6.0, 'tinggi' => count($barisSub) * 19.5, 'baris' => $barisSub];

// Banner simulasi
$maksBanner = $lebar - 2 * (20 + 1) - 22 - 14;
$barisBanner = $pdf->bungkus($banner, 'semibold', 13, $maksBanner);
$tinggiBanner = max(22.0, count($barisBanner) * $lhNormal(13)) + 28 + 2;
$blok[] = ['tipe' => 'banner', 'jarak' => 32.0, 'tinggi' => $tinggiBanner, 'baris' => $barisBanner];

// Judul kartu
$blok[] = ['tipe' => 'judul', 'jarak' => 24.0, 'tinggi' => 56.0];

// Data pembayaran (satu kolom karena @media (max-width: 900px))
foreach ($detail as $i => [$label, $nilai]) {
    $barisNilai = $pdf->bungkus((string) $nilai, 'medium', 15, $lebar);
    $tinggi = $lhNormal(12) + 4 + count($barisNilai) * $lhNormal(15);
    $blok[] = [
        'tipe'   => 'field',
        'jarak'  => $i === 0 ? 24.0 : 18.0,
        'tinggi' => $tinggi,
        'label'  => $label,
        'baris'  => $barisNilai,
    ];
}

// Sub judul rincian
$blok[] = ['tipe' => 'h3', 'jarak' => 32.0, 'tinggi' => $lhNormal(16)];

// Data tagihan
$barisTagihan = $pdf->bungkus(label_tagihan($t), 'medium', 15, $lebar);
$blok[] = [
    'tipe'   => 'field',
    'jarak'  => 12.0,
    'tinggi' => $lhNormal(12) + 4 + count($barisTagihan) * $lhNormal(15),
    'label'  => 'Tagihan',
    'baris'  => $barisTagihan,
];

// Baris komponen + total
$lh14 = $lhNormal(14);
$lh12 = $lhNormal(12);
$pertama = true;
foreach ($t['komponen'] as $k) {
    $nama = (string) $k['nama'];
    $keterangan = '';
    if (preg_match('/^(.*?) \((.*)\)$/u', $nama, $m)) {
        $nama = $m[1];
        $keterangan = $m[2];
    }
    $jumlahTeks = rupiah($k['jumlah']);
    $lebarJumlah = $pdf->lebar($jumlahTeks, 'bold', 14);
    $lebarKiri = max(60.0, $lebar - $lebarJumlah - 16);
    $barisNama = $pdf->bungkus($nama, 'regular', 14, $lebarKiri);
    $barisKet = $keterangan === '' ? [] : $pdf->bungkus($keterangan, 'regular', 12, $lebarKiri);
    $tinggi = 24 + count($barisNama) * $lh14 + count($barisKet) * $lh12;
    $blok[] = [
        'tipe'       => 'baris',
        'jarak'      => $pertama ? 12.0 : 0.0,
        'tinggi'     => $tinggi,
        'nama'       => $barisNama,
        'keterangan' => $barisKet,
        'jumlah'     => $jumlahTeks,
        'lh14'       => $lh14,
        'lh12'       => $lh12,
    ];
    $pertama = false;
}

// Total
$blok[] = [
    'tipe'   => 'total',
    'jarak'  => 4.0,
    'tinggi' => 1 + 24 + $lhNormal(18),
    'jumlah' => rupiah($b['jumlah_bayar']),
];

// Kotak abu
$barisKotak = $pdf->bungkus($kotakTeks, 'regular', 12, $lebar - 32);
$blok[] = [
    'tipe'   => 'kotak',
    'jarak'  => 20.0,
    'tinggi' => count($barisKotak) * 19.2 + 28,
    'baris'  => $barisKotak,
];

// Paginasi sederhana: blok yang tidak muat pindah ke halaman berikutnya.
$halaman = [];
$kini = [];
$y = $atas;
foreach ($blok as $item) {
    $jarak = $kini ? $item['jarak'] : 0.0;
    if ($kini && ($y + $jarak + $item['tinggi'] > $batasBawah)) {
        $halaman[] = $kini;
        $kini = [];
        $y = $atas;
        $jarak = 0.0;
    }
    $y += $jarak;
    $item['y'] = $y;
    $kini[] = $item;
    $y += $item['tinggi'];
}
if ($kini) {
    $halaman[] = $kini;
}
$totalHalaman = max(1, count($halaman));

// ---------------------------------------------------------------------------
// Alamat untuk footer (seperti URL yang dicetak browser)
// ---------------------------------------------------------------------------
$skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$folder = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/sora/bukti_pdf.php'))), '/');
if ($folder === '.' || $folder === '\\') {
    $folder = '';
}
$urlCetak = $skema . '://' . $host . $folder . '/bukti.php?kode=' . rawurlencode($kode);

// ---------------------------------------------------------------------------
// Gambar halaman
// ---------------------------------------------------------------------------
foreach ($halaman as $indeks => $daftar) {
    $pdf->halamanBaru();
    $nomor = ($indeks + 1) . '/' . $totalHalaman;

    // Kepala & kaki seperti cetak browser (Chrome: tanggal, judul, nomor halaman).
    $pdf->teks(32.67, 30.0, date('n/j/y, g:i A'), 'helvetica', 10.67, $kepala);
    $pdf->teks(396.85, 30.0, 'Bukti Bayar | SORA', 'helvetica', 10.67, $kepala, 'tengah');
    $pdf->teks(761.0, 30.0, $nomor, 'helvetica', 10.67, $kepala, 'kanan');
    $pdf->teks(32.67, 1101.3, $urlCetak, 'helvetica', 10.67, $kepala);
    $pdf->teks(761.0, 1101.3, $nomor, 'helvetica', 10.67, $kepala, 'kanan');

    foreach ($daftar as $item) {
        $y = $item['y'];
        switch ($item['tipe']) {
            case 'h1':
                $dasar = $pdf->dasarBaris($y, $item['tinggi'], 34, 'semibold');
                $pdf->teks($kiri, $dasar, 'Bukti Bayar', 'semibold', 34, $hitam);
                break;

            case 'sub':
                $pdf->teksBaris($kiri, $y, 19.5, $item['baris'], 'bold', 13, $teksSub);
                break;

            case 'banner':
                $pdf->kotak($kiri, $y, $lebar, $item['tinggi'], 6, $bannerBg, $bannerTepi, 1.0);
                $ikonX = $kiri + 1 + 20;
                $ikonY = $y + ($item['tinggi'] - 22) / 2;
                $pdf->ikonPeringatan($ikonX, $ikonY, 22, $bannerTeks, 2.0);
                $tinggiTeks = count($item['baris']) * $lhNormal(13);
                $isiBanner = $item['tinggi'] - 30;
                $teksTop = $y + 15 + max(0.0, ($isiBanner - $tinggiTeks) / 2);
                $pdf->teksBaris($kiri + 1 + 20 + 22 + 14, $teksTop, $lhNormal(13), $item['baris'], 'semibold', 13, $bannerTeks);
                break;

            case 'judul':
                $pdf->kotak($kiri, $y, 56, 56, 8, $biruMuda);
                $pdf->ikonStruk($kiri + 15, $y + 15, 26, $biru, 2.0);
                $lhKecil = $lhNormal(11);
                $lhBesar = $lhNormal(24);
                $offset = $y + max(0.0, (56 - ($lhKecil + $lhBesar)) / 2);
                $xTeks = $kiri + 56 + 16;
                $pdf->teks($xTeks, $pdf->dasarBaris($offset, $lhKecil, 11, 'semibold'), 'SIMULASI · BUKTI BUKAN SAH', 'semibold', 11, $biru);
                $pdf->teks($xTeks, $pdf->dasarBaris($offset + $lhKecil, $lhBesar, 24, 'medium'), 'Bukti Pembayaran', 'medium', 24, $hitam);
                break;

            case 'field':
                $lhLabel = $lhNormal(12);
                $lhNilai = $lhNormal(15);
                $pdf->teks($kiri, $pdf->dasarBaris($y, $lhLabel, 12, 'regular'), $item['label'], 'regular', 12, $abu);
                $pdf->teksBaris($kiri, $y + $lhLabel + 4, $lhNilai, $item['baris'], 'medium', 15, $hitam);
                break;

            case 'h3':
                $pdf->teks($kiri, $pdf->dasarBaris($y, $item['tinggi'], 16, 'semibold'), 'Rincian pembayaran', 'semibold', 16, $hitam);
                break;

            case 'baris':
                $namaTop = $y + 12;
                $pdf->teksBaris($kiri, $namaTop, $item['lh14'], $item['nama'], 'regular', 14, $nilaiSpan);
                $pdf->teks($kanan, $pdf->dasarBaris($namaTop, $item['lh14'], 14, 'bold'), $item['jumlah'], 'bold', 14, $hitam, 'kanan');
                if ($item['keterangan']) {
                    $ketTop = $namaTop + count($item['nama']) * $item['lh14'];
                    $pdf->teksBaris($kiri, $ketTop, $item['lh12'], $item['keterangan'], 'regular', 12, $abu);
                }
                break;

            case 'total':
                $pdf->garis($kiri, $y + 0.5, $kanan, $y + 0.5, $garis, 1.0);
                $lhTotal = $lhNormal(18);
                $isiTop = $y + 1 + 12;
                $pdf->teks($kiri, $pdf->dasarBaris($isiTop, $lhTotal, 18, 'semibold'), 'Total', 'semibold', 18, $hitam);
                $pdf->teks($kanan, $pdf->dasarBaris($isiTop, $lhTotal, 18, 'bold'), $item['jumlah'], 'bold', 18, $hitam, 'kanan');
                break;

            case 'kotak':
                $pdf->kotak($kiri, $y, $lebar, $item['tinggi'], 6, $kotakBg);
                $pdf->teksBaris($kiri + 16, $y + 14, 19.2, $item['baris'], 'regular', 12, $hitam);
                break;
        }
    }
}

$pdfBiner = $pdf->buat();

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="bukti-bayar-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $kode) . '.pdf"');
header('Content-Length: ' . strlen($pdfBiner));
header('Cache-Control: private, max-age=0');
echo $pdfBiner;
