<?php
// Seeder massal: membuat banyak tagihan fiktif untuk Pengguna Budi dan Siti.
// Jalankan SETELAH seeder.php, seeder_siti.php, dan seeder modul lainnya.
//   Browser: http://localhost/sora/database/seeder_banyak.php?jumlah=12
//   Terminal: php database/seeder_banyak.php 12
// Aman diulang: nomor tagihan yang sudah ada dilewati, tidak digandakan.

require_once __DIR__ . '/../config/koneksi.php';

if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Seeder hanya dapat dijalankan dari localhost.');
}
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$permintaan = PHP_SAPI === 'cli' ? ($argv[1] ?? 12) : ($_GET['jumlah'] ?? 12);
$jumlah = min(50, max(1, (int) $permintaan));

$db = db();
$cari = $db->prepare('SELECT id_pengguna FROM pengguna WHERE nik = ?');
$idAdmin = $idBudi = $idSiti = 0;
foreach (['idAdmin' => '3319010101900001', 'idBudi' => '3319020202950002', 'idSiti' => '3319036005980003'] as $var => $nik) {
    $cari->execute([$nik]);
    $$var = (int) $cari->fetchColumn();
}
$modul = [];
foreach ($db->query("SELECT id_modul, kode_modul FROM modul_tagihan") as $r) {
    $modul[$r['kode_modul']] = (int) $r['id_modul'];
}
if (!$idAdmin || !$idBudi || !$idSiti || !isset($modul['PKB'], $modul['ETILANG'], $modul['BPJS'], $modul['PAJAK_USAHA'])) {
    exit("Jalankan seeder.php, seeder_siti.php, dan seeder modul terlebih dahulu.\n");
}

$cekWarga = $db->query("SELECT id_pengguna, nama_lengkap, nik FROM pengguna WHERE id_pengguna IN ($idBudi, $idSiti) ORDER BY id_pengguna")->fetchAll();
$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');

$merek = ['Honda Beat', 'Yamaha NMAX', 'Toyota Avanza', 'Daihatsu Xenia', 'Suzuki Nex II', 'Honda Vario'];
$usaha = ['Warung Makan Bu Sari', 'Kedai Kopi Pagi', 'Rumah Makan Padang Sederhana', 'Bakso & Mie Ayam', 'Katering Rumahan', 'Toko Oleh-Oleh'];
$hariIni = new DateTime('2026-12-15');
$dibuat = 0;
$dll = 0;
$no = 100000;

function simpan(PDO $db, PDOStatement $cekT, PDOStatement $tamT, PDOStatement $tamK, array $t, int $idModul, int $dibuatOleh): bool
{
    $cekT->execute([$t['nomor']]);
    if ($cekT->fetchColumn()) {
        return false;
    }
    $total = array_sum(array_column($t['komponen'], 1));
    $tamT->execute([$t['pemilik'], $idModul, $dibuatOleh, $t['nomor'], $t['pengenal'], $t['periode'], $total, $t['jatuh_tempo'], json_encode($t['rinci'], JSON_UNESCAPED_UNICODE)]);
    $idT = (int) $db->lastInsertId();
    foreach ($t['komponen'] as $i => [$nama, $jumlah, $penerima, $tingkat]) {
        $tamK->execute([$idT, $nama, $jumlah, $penerima, $tingkat, $i + 1]);
    }
    return true;
}

function tempo(int $hari): string
{
    global $hariIni;
    $d = clone $hariIni;
    $d->modify(($hari >= 0 ? '+' : '') . $hari . ' days');
    return $d->format('Y-m-d');
}

foreach ($cekWarga as $w) {
    $id = (int) $w['id_pengguna'];
    $nama = $w['nama_lengkap'];
    $nik = $w['nik'];
    $namaDepan = explode(' ', $nama)[0];

    for ($i = 1; $i <= $jumlah; $i++) {
        $no++;
        $nomorTagihan = 'SORA-TGH-' . $no;
        $akhir = chr(65 + intdiv($i - 1, 26)) . chr(65 + ($i - 1) % 26);
        $nopol = 'K' . (3000 + $i) . $akhir;
        $tahun = 2015 + ($i % 9);
        $telat = $i % 3 === 0;
        $pokok = 150000 + ($i % 6) * 35000;
        $opsen = (int) round($pokok * 0.66);
        $komponen = [
            ['PKB pokok (provinsi)', $pokok, 'Pemerintah Provinsi', 'provinsi'],
            ['Opsen PKB (kabupaten/kota)', $opsen, 'Pemerintah Kabupaten/Kota', 'kabupaten'],
            ['SWDKLLJ', 35000, 'PT Jasa Raharja', 'pusat'],
        ];
        if ($telat) {
            $komponen[] = ['Denda keterlambatan', 25000 * (1 + ($i % 3)), 'Pemerintah Provinsi', 'provinsi'];
        }
        $t = [
            'nomor' => $nomorTagihan, 'pemilik' => $id, 'pengenal' => $nopol,
            'periode' => (string) (2026 + ($i % 2)), 'jatuh_tempo' => tempo($telat ? -30 * ($i % 4 + 1) : 30 * ($i % 5 + 1)),
            'rinci' => [
                'nomor_polisi' => 'K ' . (3000 + $i) . ' ' . $akhir, 'nama_pemilik' => $nama,
                'merek_tipe' => $merek[($i - 1) % count($merek)], 'jenis_kendaraan' => $i % 2 ? 'Sepeda motor' : 'Mobil penumpang',
                'tahun_pembuatan' => $tahun, 'nomor_rangka' => 'MHK' . str_pad((string) $no, 13, '0', STR_PAD_LEFT),
                'nomor_mesin' => 'MES' . str_pad((string) $no, 10, '0', STR_PAD_LEFT),
                'tgl_berlaku_stnk' => tempo(120), 'masa_pajak_mulai' => tempo(-60), 'masa_pajak_akhir' => tempo(300),
            ],
            'komponen' => $komponen,
        ];
        if (simpan($db, $cekT, $tamT, $tamK, $t, $modul['PKB'], $idAdmin)) $dibuat++; else $dll++;
    }

    for ($i = 1; $i <= $jumlah; $i++) {
        $no++;
        $jenis = $i % 2 ? 'di_tempat' : 'etle';
        $kode = ($jenis === 'di_tempat' ? 'TLG' : 'ETLE') . '2026' . str_pad((string) (500 + $i), 5, '0', STR_PAD_LEFT);
        $komponen = [['Denda tilang', 150000 + ($i % 7) * 50000, 'Kas Negara (PNBP)', 'pusat']];
        if ($jenis === 'di_tempat') {
            $komponen[] = ['Biaya perkara', 30000, 'Kas Negara (PNBP)', 'pusat'];
        }
        $t = [
            'nomor' => 'SORA-TGH-' . $no, 'pemilik' => $id, 'pengenal' => $kode,
            'periode' => '2026', 'jatuh_tempo' => tempo($i % 4 === 0 ? -10 : 20),
            'rinci' => [
                'jenis_tilang' => $jenis, 'nomor_tilang' => $jenis === 'di_tempat'
                    ? 'TLG-2026-' . str_pad((string) (500 + $i), 5, '0', STR_PAD_LEFT)
                    : 'ETLE-2026-' . str_pad((string) (500 + $i), 5, '0', STR_PAD_LEFT),
                'nama_pelanggar' => $nama, 'nomor_polisi' => 'K ' . (4000 + $i) . ' ' . chr(65 + $i % 26) . chr(65 + ($i + 1) % 26),
                'jenis_pelanggaran' => $i % 2 ? 'Tidak memakai helm standar nasional' : 'Menerobos lampu lalu lintas merah',
                'pasal' => $i % 2 ? 'Pasal 291 ayat (1) UU 22/2009' : 'Pasal 287 ayat (2) UU 22/2009',
                'lokasi_kejadian' => 'Jl. Jenderal Sudirman No. ' . $i . ', Kudus',
                'tanggal_pelanggaran' => tempo(-($i % 15 + 1)), 'barang_bukti' => $i % 2 ? 'SIM C' : 'STNK',
                'kejaksaan_negeri' => 'Kejaksaan Negeri Kudus',
            ],
            'komponen' => $komponen,
        ];
        if (simpan($db, $cekT, $tamT, $tamK, $t, $modul['ETILANG'], $idAdmin)) $dibuat++; else $dll++;
    }

    for ($i = 1; $i <= $jumlah; $i++) {
        $no++;
        $kartu = '0002' . str_pad((string) (100000000 + $i), 9, '0', STR_PAD_LEFT);
        $kelas = $i % 2 ? 'Kelas II' : 'Kelas I';
        $tarif = $i % 2 ? 100000 : 150000;
        $anggota = [
            ['nama' => $nama, 'hubungan' => 'Kepala keluarga', 'iuran' => 3 * $tarif],
            ['nama' => $namaDepan . ' Keluarga', 'hubungan' => 'Istri/suami', 'iuran' => 3 * $tarif],
        ];
        $t = [
            'nomor' => 'SORA-TGH-' . $no, 'pemilik' => $id, 'pengenal' => $kartu,
            'periode' => 'Okt-Des 2026', 'jatuh_tempo' => tempo($i % 3 === 0 ? -20 : 25),
            'rinci' => [
                'no_kartu' => $kartu, 'nama_peserta' => $nama, 'nik_peserta' => $nik,
                'kelas_rawat' => $kelas, 'jumlah_anggota' => 2, 'anggota' => $anggota,
            ],
            'komponen' => [
                ['Iuran Oktober 2026 (2 x Rp ' . number_format($tarif, 0, ',', '.') . ')', 2 * $tarif, 'BPJS Kesehatan', 'pusat'],
                ['Iuran November 2026 (2 x Rp ' . number_format($tarif, 0, ',', '.') . ')', 2 * $tarif, 'BPJS Kesehatan', 'pusat'],
                ['Iuran Desember 2026 (2 x Rp ' . number_format($tarif, 0, ',', '.') . ')', 2 * $tarif, 'BPJS Kesehatan', 'pusat'],
            ],
        ];
        if (simpan($db, $cekT, $tamT, $tamK, $t, $modul['BPJS'], $idAdmin)) $dibuat++; else $dll++;
    }

    for ($i = 1; $i <= $jumlah; $i++) {
        $no++;
        $npwpd = 'P.1.' . str_pad((string) (7000000 + $i), 7, '0', STR_PAD_LEFT) . '.19.' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
        $pengenal = preg_replace('/[^A-Z0-9]/', '', strtoupper($npwpd));
        $omzet = 8000000 + ($i % 8) * 2000000;
        $pajak = (int) round($omzet * 0.1);
        $komponen = [['PBJT makanan dan minuman (10% dari omzet Rp ' . number_format($omzet, 0, ',', '.') . ')', $pajak, 'Pemerintah Kabupaten/Kota', 'kabupaten']];
        if ($i % 4 === 0) {
            $komponen[] = ['Denda', (int) round($pajak * 0.02), 'Pemerintah Kabupaten/Kota', 'kabupaten'];
        }
        $t = [
            'nomor' => 'SORA-TGH-' . $no, 'pemilik' => $id, 'pengenal' => $pengenal,
            'periode' => 'November 2026', 'jatuh_tempo' => tempo($i % 4 === 0 ? -15 : 30),
            'rinci' => [
                'npwpd' => $npwpd, 'nama_usaha' => $usaha[($i - 1) % count($usaha)] . ' ' . $namaDepan,
                'jenis_usaha' => $i % 2 ? 'Rumah makan' : 'Kafe',
                'alamat_usaha' => 'Jl. Pajak No. ' . $i . ', Kudus', 'masa_pajak' => 'November 2026',
            ],
            'komponen' => $komponen,
        ];
        if (simpan($db, $cekT, $tamT, $tamK, $t, $modul['PAJAK_USAHA'], $idAdmin)) $dibuat++; else $dll++;
    }
}

echo "[OK] $dibuat tagihan baru dibuat, $dll tagihan dilewati (sudah ada).\n";
echo "Permintaan: $jumlah tagihan per modul per warga (Budi & Siti).\n";
echo "Total tagihan sekarang: " . $db->query('SELECT COUNT(*) FROM tagihan')->fetchColumn() . "\n";
echo "Selesai. Semua nominal fiktif untuk simulasi.\n";
