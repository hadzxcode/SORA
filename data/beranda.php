<?php
// Semua ISI beranda ada di sini. Angka APBD adalah CONTOH, bukan data resmi.

$fasilitas = [
    // [ikon, judul, baris 1, baris 2]
    ['chat',  'Pelaporan',       'Sora bakal menerima semua laporan dan keluh', 'kesah kamu'],
    ['kartu', 'Tagihan Terpadu', 'Sora akan membantu kamu dalam melakukan',     'pembayan yang terpusat'],
    ['file',  'Pemberkasan',     'Sora akan membantu kamu dalam melengkapi',    'berkas yang kamu butuhkan'],
];

// Pendapatan (miliar rupiah): [target, realisasi] untuk 7 batang
$pendapatan = [
    '2024' => [[2100,900], [1900,400], [2600,700], [2200,650], [2700,1400], [2000,700], [2800,900]],
    '2025' => [[2300,1000], [2000,430], [2800,720], [2400,700], [2850,1500], [2100,760], [3000,950]],
    '2026' => [[2494,1125], [2156,469], [3037,769], [2625,769], [3056,1575], [2250,825], [3262,1012]],
];
$labelSumbu = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul']; // data contoh, satu label per batang

// Belanja per urusan: [nama, pagu, realisasi]
$namaUrusan = ['Pendidikan', 'Kesehatan', 'Pekerjaan Umum', 'Perumahan', 'Sosial', 'Perhubungan', 'Pertanian', 'Pariwisata'];
$belanja = [
    '2024' => [[380,150], [440,260], [360,120], [340,95], [370,195], [450,260], [310,115], [290,50]],
    '2025' => [[400,160], [465,275], [385,130], [360,100], [390,205], [475,275], [330,125], [305,55]],
    '2026' => [[426,170], [489,292], [408,143], [382,109], [415,219], [498,292], [352,132], [324,59]],
];

// Data APBD bisa diubah admin lewat dashboard. Bila tabel belum ada, pakai nilai bawaan di atas.
if (empty($APBD_SKIP_DB)) {
    try {
        require_once __DIR__ . '/../config/koneksi.php';
        $baris = db()->query('SELECT tahun, kategori, urutan, label, target, realisasi
                              FROM apbd_data ORDER BY urutan')->fetchAll();
        if ($baris) {
            $pendapatanDb = [];
            $belanjaDb = [];
            foreach ($baris as $r) {
                $tahunDb = (string) $r['tahun'];
                $urutan = max(0, (int) $r['urutan'] - 1);
                $nilai = [(float) $r['target'], (float) $r['realisasi']];
                if ($r['kategori'] === 'pendapatan') {
                    $pendapatanDb[$tahunDb][$urutan] = $nilai;
                    $labelSumbu[$urutan] = (string) $r['label'];
                } else {
                    $belanjaDb[$tahunDb][$urutan] = $nilai;
                    $namaUrusan[$urutan] = (string) $r['label'];
                }
            }
            if ($pendapatanDb) {
                ksort($pendapatanDb);
                $pendapatan = $pendapatanDb;
            }
            if ($belanjaDb) {
                ksort($belanjaDb);
                $belanja = $belanjaDb;
            }
            ksort($labelSumbu);
            ksort($namaUrusan);
        }
    } catch (Throwable $e) {
        // Tabel/config belum tersedia: biarkan nilai bawaan yang dipakai.
    }
}

// Tanya jawab: [ikon, pertanyaan, jawaban]. Teks masih mengikuti desain, ganti sebelum dikumpulkan.
$contoh = 'Webflow stands out as the leading no-code platform by giving users complete creative control over their websites without relying on developers.';
$isiFaq = [
    ['info',     'Lorem ipsum dolor sit amet',         $contoh],
    ['hati',     'Consectetur adipiscing elit',        $contoh],
    ['daftar',   'Sed do eiusmod tempor incididunt',   $contoh],
    ['medali',   'Ut enim ad minim veniam',            $contoh],
    ['kalender', 'Duis aute irure dolor in reprehenderit', $contoh],
];
// Tanya jawab: [ikon, pertanyaan, jawaban]. Disusun dari PRD SORA.
$faq = [
    'General' => [
        ['info',     'Tentang SORA',               'SORA adalah portal layanan daerah dalam satu tempat: tagihan, pelaporan, dan pemberkasan. Saat ini masih prototipe, sehingga seluruh data dan transaksinya simulasi.'],
        ['daftar',   'Cara membuat akun',          'Buka halaman Daftar, lalu isi nama lengkap, NIK fiktif 16 angka, nomor HP, alamat, dan password. Email boleh dikosongkan.'],
        ['hati',     'Laporan dan aspirasi warga', 'Warga dapat mengirim pengaduan atau aspirasi. Setiap kiriman memperoleh nomor tiket, misalnya SORA-LAP-0001, untuk memantau tanggapannya.'],
        ['kalender', 'Tahapan status laporan',     'Laporan bergerak dari Diterima, Diverifikasi, Diproses, hingga Selesai. Bila ditolak, alasannya dicantumkan.'],
        ['medali',   'Keamanan data pengguna',     'Password disimpan dalam bentuk acak (hash) dan setiap warga hanya dapat melihat datanya sendiri. Jangan memakai NIK atau dokumen asli di prototipe ini.'],
    ],
    'Berkas' => [
        ['daftar',   'Jenis surat yang tersedia',  'Surat Keterangan Domisili, SKTM, pemberkasan UMKM, Surat Pengantar Pernikahan, dan Surat Pengantar Kematian.'],
        ['info',     'Cara mengajukan berkas',     'Masuk ke akun, pilih jenis surat, lengkapi formulir, lalu unggah lampiran persyaratan. Pengajuan memperoleh nomor, misalnya SORA-BRK-0001.'],
        ['kalender', 'Tahapan status pengajuan',   'Pengajuan berstatus Diajukan, kemudian Diverifikasi, lalu Disetujui atau Ditolak. Admin juga dapat meminta revisi disertai alasan.'],
        ['hati',     'Perbaikan berkas',           'Jika diminta revisi, perbaiki data atau lampiran lalu kirim ulang. Nomor pengajuan Anda tetap sama.'],
        ['medali',   'Keabsahan dokumen hasil',    'Dokumen PDF dapat diunduh setelah disetujui, tetapi hanya contoh. Dokumen tersebut bukan surat resmi instansi mana pun.'],
    ],
    'Metode Pembayaran' => [
        ['kartu',    'Tagihan yang dapat dibayar', 'BPJS, pajak usaha, pajak reklame, Pajak Kendaraan Bermotor, PBB-P2, dan e-Tilang.'],
        ['info',     'Pilihan cara bayar',         'Tersedia virtual account, QRIS, dan e-wallet melalui Midtrans Sandbox. Tidak ada uang sungguhan yang berpindah.'],
        ['daftar',   'Membayar beberapa tagihan',  'Pilih satu atau beberapa tagihan sekaligus, lalu selesaikan dalam satu transaksi.'],
        ['kalender', 'Pembayaran yang belum selesai', 'Selama menunggu pembayaran, tagihan terkunci. Jika gagal atau dibatalkan, tagihan kembali menjadi belum bayar. Jika kedaluwarsa, tagihan diterbitkan ulang.'],
        ['medali',   'Bukti pembayaran',           'Setiap pembayaran yang berhasil menghasilkan bukti digital berlabel simulasi yang dapat diunduh sebagai PDF.'],
    ],
];