<?php
// Riwayat pembayaran milik warga yang login
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

$filter = (string) ($_GET['status'] ?? '');
if (!isset(STATUS_BAYAR[$filter]) || $filter === 'dibatalkan') {
    $filter = '';
}

// Kartu ringkasan
$st = $db->prepare("SELECT
        COALESCE(SUM(CASE WHEN status = 'berhasil' AND waktu_bayar >= ? THEN jumlah_bayar END), 0) AS total_bulan,
        COALESCE(SUM(status = 'berhasil' AND waktu_bayar >= ?), 0) AS jumlah_berhasil,
        COALESCE(SUM(status = 'pending'), 0) AS jumlah_pending,
        COALESCE(SUM(status IN ('gagal', 'kedaluwarsa')), 0) AS jumlah_gagal
    FROM pembayaran WHERE id_pengguna = ?");
$awalBulan = date('Y-m-01 00:00:00');
$st->execute([$awalBulan, $awalBulan, $saya['id']]);
$ringkas = $st->fetch();

// Daftar transaksi
$sql = "SELECT p.kode_transaksi, p.metode_bayar, p.status, COALESCE(p.waktu_bayar, p.created_at) AS waktu, t.nomor_tagihan
        FROM pembayaran p JOIN tagihan t ON t.id_tagihan = p.id_tagihan
        WHERE p.id_pengguna = ?" . ($filter ? ' AND p.status = ?' : '') . ' ORDER BY waktu DESC, p.id_pembayaran DESC LIMIT 100';
$st = $db->prepare($sql);
$st->execute($filter ? [$saya['id'], $filter] : [$saya['id']]);
$baris = [];
foreach ($st->fetchAll() as $r) {
    $r['t'] = ambil_tagihan($db, $r['nomor_tagihan']);
    $baris[] = $r;
}

$tombolFilter = ['' => 'Semua', 'berhasil' => 'Berhasil', 'pending' => 'Pending', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa'];

$judul = 'Riwayat Pembayaran | SORA';
$css = 'assets/css/tagihan.css';
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <a href="tagihan.php">Tagihan Terpadu</a>/ <span>Riwayat Pembayaran</span>
        </nav>

        <h1>Riwayat Pembayaran</h1>
        <p class="sub">Semua transaksi pembayaran Anda beserta bukti bayarnya. Transaksi yang sudah terjadi tidak dapat diubah.</p>

        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Pembayaran memakai Midtrans sandbox. Tidak ada uang sungguhan yang berpindah, dan semua tagihan serta nominal bersifat fiktif.</p>

        <div class="ringkas">
            <div><small>Total dibayar bulan ini</small><strong><?= e(rupiah($ringkas['total_bulan'])) ?></strong><em><?= (int) $ringkas['jumlah_berhasil'] ?> transaksi berhasil</em></div>
            <div><small>Menunggu pembayaran</small><strong><?= (int) $ringkas['jumlah_pending'] ?></strong><em>Selesaikan sebelum batas waktu</em></div>
            <div><small>Gagal atau kedaluwarsa</small><strong><?= (int) $ringkas['jumlah_gagal'] ?></strong><em>Bisa dibayar ulang</em></div>
        </div>

        <nav class="filter" aria-label="Saring status">
            <?php foreach ($tombolFilter as $nilai => $teks): ?>
                <a href="riwayat.php<?= $nilai ? '?status=' . $nilai : '' ?>"<?= $nilai === $filter ? ' class="aktif" aria-current="true"' : '' ?>><?= e($teks) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="tabel-bungkus">
            <table class="tabel">
                <thead>
                    <tr><th>Kode transaksi</th><th>Tagihan</th><th>Waktu</th><th>Metode</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($baris as $r): ?>
                    <?php
                    $t = $r['t'];
                    $halaman = HALAMAN_MODUL[$t['kode_modul']] ?? 'tagihan.php';
                    ?>
                    <tr>
                        <td><?= e($r['kode_transaksi']) ?></td>
                        <td><strong><?= e($t['nama_modul']) ?></strong><small><?= e($t['pengenal']) ?> · <?= e($t['periode']) ?></small></td>
                        <td><?= e(tanggal_id($r['waktu'], true)) ?></td>
                        <td><?= e(METODE[$r['metode_bayar']][0]) ?></td>
                        <td><?= lencana(kelas_status_bayar($r['status']), STATUS_BAYAR[$r['status']]) ?></td>
                        <td>
                            <?php if ($r['status'] === 'berhasil'): ?>
                                <a class="tautan" href="bukti.php?kode=<?= urlencode($r['kode_transaksi']) ?>">Bukti bayar</a>
                                <a class="tautan" href="bukti_pdf.php?kode=<?= urlencode($r['kode_transaksi']) ?>">PDF</a>
                            <?php elseif ($r['status'] === 'pending'): ?>
                                <a class="tautan" href="<?= e($halaman) ?>?langkah=3&amp;t=<?= urlencode($t['nomor_tagihan']) ?>">Lanjutkan</a>
                            <?php else: ?>
                                <a class="tautan" href="<?= e($halaman) ?>?langkah=2&amp;t=<?= urlencode($t['nomor_tagihan']) ?>">Bayar ulang</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$baris): ?>
                    <tr><td colspan="6" class="kosong">Belum ada transaksi<?= $filter ? ' dengan status ini' : '' ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
