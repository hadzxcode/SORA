<?php
// Seeder SORA tahap 1: membuat tabel pengguna dan 2 akun dummy (1 admin, 1 warga).
// Jalankan SEKALI lewat browser:  http://localhost/sora/database/seeder.php
// atau lewat terminal:            php database/seeder.php
// Aman dijalankan ulang: akun yang sudah ada hanya diperbarui, tidak digandakan.

require_once __DIR__ . '/../config/koneksi.php';

// Hanya boleh dijalankan dari komputer sendiri
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Seeder hanya dapat dijalankan dari localhost.');
}
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$db = db();

// 1. Buat tabel
$sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/skema.sql'));
foreach (array_filter(array_map('trim', explode(';', $sql))) as $perintah) {
    $db->exec($perintah);
}
echo "[OK] Semua tabel siap.\n";

// 2. Akun dummy (seluruh data fiktif)
$akun = [
    [
        'nik'      => '3319010101900001',
        'nama'     => 'Admin SORA',
        'email'    => 'admin@sora.test',
        'hp'       => '081234567801',
        'alamat'   => 'Kantor Pemerintah Daerah (data simulasi)',
        'password' => 'admin12345',
        'role'     => 'admin',
    ],
    [
        'nik'      => '3319020202950002',
        'nama'     => 'Budi Santoso',
        'email'    => 'budi@sora.test',
        'hp'       => '081234567802',
        'alamat'   => 'Jl. Melati No. 10, Kudus (data simulasi)',
        'password' => 'warga12345',
        'role'     => 'masyarakat',
    ],
];

$sqlAkun = 'INSERT INTO pengguna (nik, nama_lengkap, email, no_hp, alamat, password_hash, role, status_akun)
        VALUES (:nik, :nama, :email, :hp, :alamat, :hash, :role, \'aktif\')
        ON DUPLICATE KEY UPDATE
            nama_lengkap = VALUES(nama_lengkap), email = VALUES(email), no_hp = VALUES(no_hp),
            alamat = VALUES(alamat), password_hash = VALUES(password_hash),
            role = VALUES(role), status_akun = \'aktif\'';
$stmt = $db->prepare($sqlAkun);

foreach ($akun as $a) {
    $stmt->execute([
        ':nik'    => $a['nik'],
        ':nama'   => $a['nama'],
        ':email'  => $a['email'],
        ':hp'     => $a['hp'],
        ':alamat' => $a['alamat'],
        ':hash'   => password_hash($a['password'], PASSWORD_DEFAULT),
        ':role'   => $a['role'],
    ]);
    echo "[OK] Akun {$a['role']}: NIK {$a['nik']} | password {$a['password']}\n";
}

// 3. Enam modul tagihan
$modul = [
    ['BPJS', 'BPJS Kesehatan', 'bpjs'],
    ['PAJAK_USAHA', 'Pajak Usaha (PBJT makanan dan minuman)', 'pajak'],
    ['PAJAK_REKLAME', 'Pajak Reklame', 'pajak'],
    ['PKB', 'Pajak Kendaraan Bermotor', 'pajak'],
    ['PBB', 'PBB-P2', 'pajak'],
    ['ETILANG', 'e-Tilang', 'etilang'],
];
$st = $db->prepare('INSERT IGNORE INTO modul_tagihan (kode_modul, nama_modul, kelompok) VALUES (?, ?, ?)');
foreach ($modul as $m) {
    $st->execute($m);
}
echo "[OK] 6 modul tagihan siap.\n";

// 4. Tagihan PKB fiktif. Komponen: [nama, jumlah, penerima, tingkat, ] (total = jumlah semua komponen, BR-01)
$idAdmin = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE nik = '3319010101900001'")->fetchColumn();
$idWarga = (int) $db->query("SELECT id_pengguna FROM pengguna WHERE nik = '3319020202950002'")->fetchColumn();
$idPkb   = (int) $db->query("SELECT id_modul FROM modul_tagihan WHERE kode_modul = 'PKB'")->fetchColumn();

$tagihanPkb = [
    [
        'nomor' => 'SORA-TGH-000001', 'pemilik' => $idWarga, 'pengenal' => 'K1234AB', 'periode' => '2027',
        'jatuh_tempo' => '2027-02-15',
        'rinci' => [
            'nomor_polisi' => 'K 1234 AB', 'nama_pemilik' => 'Budi Santoso', 'merek_tipe' => 'Honda Beat',
            'jenis_kendaraan' => 'Sepeda motor', 'tahun_pembuatan' => 2019,
            'nomor_rangka' => 'MH1JM0000KK000001', 'nomor_mesin' => 'JM00E0000001',
            'tgl_berlaku_stnk' => '2027-02-15', 'masa_pajak_mulai' => '2027-02-15', 'masa_pajak_akhir' => '2028-02-15',
        ],
        'komponen' => [
            ['PKB pokok (provinsi)', 180000, 'Pemerintah Provinsi', 'provinsi'],
            ['Opsen PKB (kabupaten/kota)', 118800, 'Pemerintah Kabupaten/Kota', 'kabupaten'],
            ['SWDKLLJ', 35000, 'PT Jasa Raharja', 'pusat'],
        ],
    ],
    [
        'nomor' => 'SORA-TGH-000002', 'pemilik' => null, 'pengenal' => 'K5678CD', 'periode' => '2026',
        'jatuh_tempo' => '2026-11-30',
        'rinci' => [
            'nomor_polisi' => 'K 5678 CD', 'nama_pemilik' => 'Siti Aminah', 'merek_tipe' => 'Toyota Avanza',
            'jenis_kendaraan' => 'Mobil penumpang', 'tahun_pembuatan' => 2017,
            'nomor_rangka' => 'MHKM1BA3JHK000002', 'nomor_mesin' => '3SZ0000002',
            'tgl_berlaku_stnk' => '2026-11-30', 'masa_pajak_mulai' => '2026-11-30', 'masa_pajak_akhir' => '2027-11-30',
        ],
        'komponen' => [
            ['PKB pokok (provinsi)', 250000, 'Pemerintah Provinsi', 'provinsi'],
            ['Opsen PKB (kabupaten/kota)', 165000, 'Pemerintah Kabupaten/Kota', 'kabupaten'],
            ['SWDKLLJ', 143000, 'PT Jasa Raharja', 'pusat'],
            ['Denda', 20000, 'Pemerintah Provinsi', 'provinsi'],
        ],
    ],
];

$cekT = $db->prepare('SELECT 1 FROM tagihan WHERE nomor_tagihan = ?');
$tamT = $db->prepare('INSERT INTO tagihan (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, data_rinci)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$tamK = $db->prepare('INSERT INTO komponen_tagihan (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($tagihanPkb as $t) {
    $cekT->execute([$t['nomor']]);
    if ($cekT->fetchColumn()) {
        continue; // sudah ada: jangan ubah tagihan yang mungkin sudah dibayar
    }
    $total = array_sum(array_column($t['komponen'], 1));
    $tamT->execute([$t['pemilik'], $idPkb, $idAdmin, $t['nomor'], $t['pengenal'], $t['periode'], $total, $t['jatuh_tempo'], json_encode($t['rinci'])]);
    $idT = (int) $db->lastInsertId();
    foreach ($t['komponen'] as $i => [$nama, $jumlah, $penerima, $tingkat]) {
        $tamK->execute([$idT, $nama, $jumlah, $penerima, $tingkat, $i + 1]);
    }
}
echo "[OK] Tagihan PKB contoh: K 1234 AB (milik warga), K 5678 CD (tanpa pemilik, kena denda).\n";

echo "\nTotal pengguna di db_sora: " . $db->query('SELECT COUNT(*) FROM pengguna')->fetchColumn() . "\n";
echo "Selesai. Hapus atau jangan unggah seeder.php saat hosting publik.\n";
