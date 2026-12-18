<?php
// Pengaduan/aspirasi warga: kirim laporan dan pantau statusnya.
require_once __DIR__ . '/includes/sesi.php';

$saya = wajib_login('masyarakat');
$db = db();

$kategori = [
    'pengaduan'   => 'Pengaduan',
    'aspirasi'    => 'Aspirasi',
    'pertanyaan'  => 'Pertanyaan',
    'lainnya'     => 'Lainnya',
];
$statusLaporan = [
    'diterima'    => 'Diterima',
    'diverifikasi'=> 'Diverifikasi',
    'diproses'    => 'Diproses',
    'selesai'     => 'Selesai',
    'ditolak'     => 'Ditolak',
];
$kelasStatus = [
    'diterima'    => 'info',
    'diverifikasi'=> 'pending',
    'diproses'    => 'info',
    'selesai'     => 'berhasil',
    'ditolak'     => 'gagal',
];

$isi = ['judul' => '', 'kategori' => 'pengaduan', 'isi' => ''];
$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $isi['judul'] = trim((string) ($_POST['judul'] ?? ''));
    $isi['kategori'] = (string) ($_POST['kategori'] ?? 'pengaduan');
    $isi['isi'] = trim((string) ($_POST['isi'] ?? ''));

    if (!isset($kategori[$isi['kategori']])) {
        $galat = 'Pilih kategori laporan.';
    } elseif ($isi['judul'] === '' || strlen($isi['judul']) > 150) {
        $galat = 'Judul wajib diisi dan maksimal 150 karakter.';
    } elseif (strlen($isi['isi']) < 10) {
        $galat = 'Isi laporan minimal 10 karakter.';
    } else {
        try {
            $db->beginTransaction();
            $db->prepare('INSERT INTO laporan (nomor_laporan, id_pengguna, kategori, judul, isi)
                          VALUES (?, ?, ?, ?, ?)')
               ->execute(['TEMP-' . bin2hex(random_bytes(6)), $saya['id'], $isi['kategori'], $isi['judul'], $isi['isi']]);
            $id = (int) $db->lastInsertId();
            $nomor = 'SORA-LAP-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $db->prepare('UPDATE laporan SET nomor_laporan = ? WHERE id_laporan = ?')->execute([$nomor, $id]);
            $db->commit();
            header('Location: laporan.php?ok=1');
            exit;
        } catch (Throwable $ex) {
            $db->rollBack();
            error_log('Kirim laporan gagal: ' . $ex->getMessage());
            $galat = 'Laporan gagal dikirim. Coba lagi.';
        }
    }
}

$filter = (string) ($_GET['status'] ?? '');
if (!isset($statusLaporan[$filter])) {
    $filter = '';
}
$sql = 'SELECT * FROM laporan WHERE id_pengguna = ?' . ($filter ? ' AND status = ?' : '') . ' ORDER BY id_laporan DESC LIMIT 100';
$st = $db->prepare($sql);
$st->execute($filter ? [$saya['id'], $filter] : [$saya['id']]);
$daftar = $st->fetchAll();

$judul = 'Laporan Saya | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css', 'assets/css/admin.css'];
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <span>Laporan</span>
        </nav>

        <h1>Laporan &amp; Aspirasi</h1>
        <p class="sub">Kirim pengaduan, aspirasi, atau pertanyaan. Setiap laporan mendapat nomor tiket dan dapat dipantau di sini.</p>

        <?php if (!empty($_GET['ok'])): ?>
            <p class="info" role="status">Laporan berhasil dikirim. Admin akan menanggapi melalui status di bawah.</p>
        <?php endif; ?>
        <?php if ($galat): ?>
            <p class="galat" role="alert"><?= e($galat) ?></p>
        <?php endif; ?>

        <section class="kartu-berkas laporan-form">
            <div class="kepala-kartu-berkas">
                <h2>Kirim Laporan Baru</h2>
                <p>Gunakan bahasa yang jelas dan sertakan lokasi bila menyangkut fasilitas daerah.</p>
            </div>

            <form method="post" action="laporan.php" class="laporan-grid">
                <?= input_csrf() ?>
                <label>
                    <span>Judul Laporan</span>
                    <input type="text" name="judul" maxlength="150" value="<?= e($isi['judul']) ?>" placeholder="Contoh: Lampu jalan mati di RT 02" required>
                </label>
                <label>
                    <span>Kategori</span>
                    <select name="kategori">
                        <?php foreach ($kategori as $nilai => $teks): ?>
                            <option value="<?= e($nilai) ?>" <?= $isi['kategori'] === $nilai ? 'selected' : '' ?>><?= e($teks) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="penuh">
                    <span>Isi Laporan</span>
                    <textarea name="isi" rows="5" placeholder="Jelaskan kejadian, lokasi, dan harapan Anda..." required><?= e($isi['isi']) ?></textarea>
                </label>
                <div class="aksi-bawah penuh">
                    <button type="submit" class="btn">Kirim Laporan</button>
                </div>
            </form>
        </section>

        <h2 class="bagian" id="riwayat">Riwayat Laporan Saya</h2>
        <nav class="filter" aria-label="Saring status laporan">
            <a href="laporan.php" <?= $filter === '' ? 'class="aktif" aria-current="true"' : '' ?>>Semua</a>
            <?php foreach ($statusLaporan as $nilai => $teks): ?>
                <a href="laporan.php?status=<?= e($nilai) ?>" <?= $nilai === $filter ? 'class="aktif" aria-current="true"' : '' ?>><?= e($teks) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="tabel-bungkus">
            <table class="tabel">
                <thead>
                    <tr><th>Nomor Tiket</th><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Tanggapan Admin</th></tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $l):
                    $ringkas = function_exists('mb_strimwidth')
                        ? mb_strimwidth($l['isi'], 0, 90, '...')
                        : (strlen($l['isi']) > 90 ? substr($l['isi'], 0, 90) . '...' : $l['isi']);
                ?>
                    <tr>
                        <td><strong><?= e($l['nomor_laporan']) ?></strong></td>
                        <td><?= e($l['judul']) ?><small><?= e($ringkas) ?></small></td>
                        <td><?= e($kategori[$l['kategori']]) ?></td>
                        <td><?= e(tanggal_id($l['created_at'])) ?></td>
                        <td><span class="lencana <?= e($kelasStatus[$l['status']]) ?>"><?= e($statusLaporan[$l['status']]) ?></span></td>
                        <td><?= $l['catatan_admin'] !== null && $l['catatan_admin'] !== '' ? e($l['catatan_admin']) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$daftar): ?>
                    <tr><td colspan="6" class="kosong">Belum ada laporan<?= $filter ? ' dengan status ini' : '' ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
