<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login();
$db = db();

$daftarJenis = $db->query('SELECT * FROM jenis_berkas ORDER BY id_jenis')->fetchAll();
$st = $db->prepare('SELECT p.id_pengajuan, p.nomor_pengajuan, p.status, p.tanggal_pengajuan,
                           p.file_hasil_path, j.kode_jenis, j.nama_berkas
                    FROM pengajuan_berkas p JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
                    WHERE p.id_pengguna = ? ORDER BY p.id_pengajuan DESC');
$st->execute([$saya['id']]);
$riwayat = $st->fetchAll();

$halamanAktif = [
    'SKTM'              => 'sktm.php',
    'SK_DOMISILI'       => 'domisili.php',
    'PENGANTAR_NIKAH'   => 'nikah.php',
    'PENGANTAR_KEMATIAN'=> 'kematian.php',
    'UMKM'              => 'umkm.php',
];

$judul = 'Pemberkasan | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css'];
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <span>Pemberkasan</span>
        </nav>

        <h1>Pemberkasan</h1>
        <p class="sub">Ajukan surat keterangan dan surat pengantar daerah secara daring. Berkas diperiksa admin sebelum dokumen diterbitkan.</p>

        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Dokumen yang dihasilkan bukan dokumen resmi dan semua data bersifat fiktif.</p>

        <h2 class="bagian">Pilih layanan</h2>
        <div class="modul">
            <?php foreach ($daftarJenis as $j):
                $aktif = (int) $j['status_aktif'] === 1;
                $link = $aktif ? ($halamanAktif[$j['kode_jenis']] ?? 'segera.php') : 'segera.php'; ?>
                <a href="<?= e($link) ?>" class="<?= $aktif ? '' : 'nonaktif' ?>">
                    <?= ikon('file') ?>
                    <span>
                        <strong><?= e($j['nama_berkas']) ?></strong>
                        <small><?= $aktif ? 'Ajukan sekarang' : 'Segera hadir' ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <h2 class="bagian" id="status">Riwayat Pengajuan Anda</h2>
        <div class="tabel-bungkus">
            <table class="tabel">
                <thead>
                    <tr><th>Nomor Pengajuan</th><th>Jenis Berkas</th><th>Tanggal</th><th>Status</th><th>Hasil</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td><?= e($r['nomor_pengajuan']) ?></td>
                        <td><?= e($r['nama_berkas']) ?></td>
                        <td><?= e(tanggal_id($r['tanggal_pengajuan'])) ?></td>
                        <td><span class="lencana <?= e(kelas_status_berkas($r['status'])) ?>"><?= e(STATUS_BERKAS[$r['status']]) ?></span></td>
                        <td>
                            <?php if ($r['status'] === 'disetujui' && !empty($r['file_hasil_path'])
                                      && is_file(__DIR__ . '/' . ltrim($r['file_hasil_path'], '/'))): ?>
                                <a class="tautan" href="pemberkasan/hasil.php?id=<?= (int) $r['id_pengajuan'] ?>" target="_blank" rel="noopener">Unduh PDF</a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td><a class="tautan" href="status_berkas.php?no=<?= urlencode($r['nomor_pengajuan']) ?>">Lihat detail</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$riwayat): ?>
                    <tr><td colspan="6" class="kosong">Belum ada pengajuan berkas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>