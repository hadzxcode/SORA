<?php
// Notifikasi dari keputusan admin untuk warga, serta antrean tindak lanjut untuk admin.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/berkas.php';

$saya = wajib_login(['masyarakat', 'admin']);
$db = db();
$isAdmin = ($saya['role'] ?? '') === 'admin';
$keputusanBerkas = [];
$pembaruanLaporan = [];
$antreanBerkas = [];
$antreanLaporan = [];

if ($isAdmin) {
    $st = $db->query("SELECT p.id_pengajuan, p.nomor_pengajuan, p.status, p.tanggal_pengajuan,
                             j.nama_berkas, u.nama_lengkap
                      FROM pengajuan_berkas p
                      JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
                      JOIN pengguna u ON u.id_pengguna = p.id_pengguna
                      WHERE p.status IN ('diajukan', 'diverifikasi')
                      ORDER BY p.tanggal_pengajuan ASC
                      LIMIT 50");
    $antreanBerkas = $st->fetchAll();

    $st = $db->query("SELECT id_laporan, nomor_laporan, judul, status, created_at
                      FROM laporan
                      WHERE status IN ('diterima', 'diverifikasi', 'diproses')
                      ORDER BY created_at ASC
                      LIMIT 50");
    $antreanLaporan = $st->fetchAll();
} else {
    $st = $db->prepare("SELECT p.id_pengajuan, p.nomor_pengajuan, p.status, p.nomor_surat,
                               j.nama_berkas, a.keputusan, a.catatan, a.tanggal_keputusan
                        FROM (
                            SELECT id_pengajuan, MAX(id_persetujuan) AS id_terakhir
                            FROM persetujuan_berkas
                            GROUP BY id_pengajuan
                        ) terakhir
                        JOIN persetujuan_berkas a ON a.id_persetujuan = terakhir.id_terakhir
                        JOIN pengajuan_berkas p ON p.id_pengajuan = a.id_pengajuan
                        JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
                        WHERE p.id_pengguna = ?
                        ORDER BY a.tanggal_keputusan DESC
                        LIMIT 50");
    $st->execute([(int) $saya['id']]);
    $keputusanBerkas = $st->fetchAll();

    $st = $db->prepare("SELECT nomor_laporan, judul, status, catatan_admin, updated_at
                        FROM laporan
                        WHERE id_pengguna = ? AND updated_at > created_at
                        ORDER BY updated_at DESC
                        LIMIT 50");
    $st->execute([(int) $saya['id']]);
    $pembaruanLaporan = $st->fetchAll();
}

$judul = 'Notifikasi | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css?v=notification-1'];
require __DIR__ . '/includes/header.php';
?>
<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="<?= $isAdmin ? 'admin/dashboard.php' : 'index.php' ?>"><?= $isAdmin ? 'Dashboard Admin' : 'Home' ?></a>/
            <span>Notifikasi</span>
        </nav>

        <h1><?= $isAdmin ? 'Notifikasi Admin' : 'Notifikasi' ?></h1>
        <p class="sub">
            <?= $isAdmin
                ? 'Pengajuan berkas dan laporan yang membutuhkan tindak lanjut admin.'
                : 'Pembaruan keputusan admin untuk pengajuan berkas dan laporan Anda.' ?>
        </p>

        <?php if ($isAdmin): ?>
            <section class="kartu-status-berkas notifikasi-panel">
                <div class="status-kepala">
                    <div>
                        <strong>Pengajuan berkas menunggu tindakan</strong>
                        <small><?= count($antreanBerkas) ?> pengajuan</small>
                    </div>
                    <a class="tautan" href="admin/dashboard.php?hal=berkas">Buka antrean</a>
                </div>
                <?php if ($antreanBerkas): ?>
                    <div class="notifikasi-daftar">
                        <?php foreach ($antreanBerkas as $item): ?>
                            <article class="notifikasi-item">
                                <span class="notifikasi-ikon"><?= ikon('file') ?></span>
                                <div class="notifikasi-isi">
                                    <strong><?= e($item['nama_berkas']) ?> dari <?= e($item['nama_lengkap']) ?></strong>
                                    <p><?= e($item['nomor_pengajuan']) ?> · <?= e(STATUS_BERKAS[$item['status']] ?? $item['status']) ?></p>
                                    <small>Diajukan <?= e(tanggal_id($item['tanggal_pengajuan'], true)) ?></small>
                                </div>
                                <a class="tautan" href="admin/dashboard.php?hal=berkas">Tinjau</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="notifikasi-kosong">Tidak ada pengajuan berkas yang menunggu tindakan.</p>
                <?php endif; ?>
            </section>

            <section class="kartu-status-berkas notifikasi-panel">
                <div class="status-kepala">
                    <div>
                        <strong>Laporan warga perlu ditindaklanjuti</strong>
                        <small><?= count($antreanLaporan) ?> laporan aktif</small>
                    </div>
                    <a class="tautan" href="admin/dashboard.php?hal=laporan">Buka moderasi laporan</a>
                </div>
                <?php if ($antreanLaporan): ?>
                    <div class="notifikasi-daftar">
                        <?php foreach ($antreanLaporan as $item): ?>
                            <article class="notifikasi-item">
                                <span class="notifikasi-ikon"><?= ikon('chat') ?></span>
                                <div class="notifikasi-isi">
                                    <strong><?= e($item['judul']) ?></strong>
                                    <p><?= e($item['nomor_laporan']) ?> · <?= e(ucfirst($item['status'])) ?></p>
                                    <small>Dikirim <?= e(tanggal_id($item['created_at'], true)) ?></small>
                                </div>
                                <a class="tautan" href="admin/dashboard.php?hal=laporan">Tinjau</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="notifikasi-kosong">Tidak ada laporan yang menunggu tindak lanjut.</p>
                <?php endif; ?>
            </section>

        <?php else: ?>
            <section class="kartu-status-berkas notifikasi-panel">
                <div class="status-kepala">
                    <div>
                        <strong>Keputusan pengajuan berkas</strong>
                        <small>Persetujuan, revisi, dan verifikasi dari admin</small>
                    </div>
                </div>
                <?php if ($keputusanBerkas): ?>
                    <div class="notifikasi-daftar">
                        <?php foreach ($keputusanBerkas as $item):
                            $pesan = match ($item['keputusan']) {
                                'verifikasi' => 'Berkas Anda telah diverifikasi admin.',
                                'setuju'     => 'Pengajuan disetujui. Dokumen simulasi siap dilihat pada halaman status.',
                                'revisi'     => 'Admin meminta perbaikan pada pengajuan ini.',
                                'tolak'      => 'Pengajuan ini ditolak oleh admin.',
                                default      => 'Status pengajuan diperbarui oleh admin.',
                            };
                        ?>
                            <article class="notifikasi-item">
                                <span class="notifikasi-ikon <?= e($item['keputusan']) ?>"><?= $item['keputusan'] === 'tolak' ? ikon('peringatan') : ikon('file') ?></span>
                                <div class="notifikasi-isi">
                                    <strong><?= e($pesan) ?></strong>
                                    <p><?= e($item['nama_berkas']) ?> · <?= e($item['nomor_pengajuan']) ?></p>
                                    <?php if (!empty($item['catatan'])): ?><p class="notifikasi-catatan"><?= e($item['catatan']) ?></p><?php endif; ?>
                                    <small><?= e(tanggal_id($item['tanggal_keputusan'], true)) ?></small>
                                </div>
                                <a class="tautan" href="status_berkas.php?no=<?= urlencode($item['nomor_pengajuan']) ?>">Lihat status</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="notifikasi-kosong">Belum ada keputusan admin untuk pengajuan berkas Anda.</p>
                <?php endif; ?>
            </section>

            <section class="kartu-status-berkas notifikasi-panel">
                <div class="status-kepala">
                    <div>
                        <strong>Pembaruan laporan dan aspirasi</strong>
                        <small>Tanggapan admin atas laporan yang Anda kirim</small>
                    </div>
                </div>
                <?php if ($pembaruanLaporan): ?>
                    <div class="notifikasi-daftar">
                        <?php foreach ($pembaruanLaporan as $item):
                            $statusLaporan = [
                                'diterima' => 'Laporan diterima',
                                'diverifikasi' => 'Laporan sedang diverifikasi',
                                'diproses' => 'Laporan sedang ditindaklanjuti',
                                'selesai' => 'Laporan selesai ditangani',
                                'ditolak' => 'Laporan tidak dapat ditindaklanjuti',
                            ][$item['status']] ?? 'Status laporan diperbarui';
                        ?>
                            <article class="notifikasi-item">
                                <span class="notifikasi-ikon"><?= ikon('chat') ?></span>
                                <div class="notifikasi-isi">
                                    <strong><?= e($statusLaporan) ?></strong>
                                    <p><?= e($item['judul']) ?> · <?= e($item['nomor_laporan']) ?></p>
                                    <?php if (!empty($item['catatan_admin'])): ?><p class="notifikasi-catatan"><?= e($item['catatan_admin']) ?></p><?php endif; ?>
                                    <small><?= e(tanggal_id($item['updated_at'], true)) ?></small>
                                </div>
                                <a class="tautan" href="laporan.php#riwayat">Lihat laporan</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="notifikasi-kosong">Belum ada pembaruan admin pada laporan Anda.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
