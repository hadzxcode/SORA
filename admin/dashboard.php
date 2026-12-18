<?php
// Dashboard admin SORA: ringkasan, kelola tagihan, pantau pembayaran,
// moderasi laporan, putuskan berkas, dan kelola data APBD.
require_once __DIR__ . '/../includes/sesi.php';
require_once __DIR__ . '/../includes/bayar.php';
require_once __DIR__ . '/../includes/berkas.php';
require_once __DIR__ . '/../includes/dokumen_berkas.php';
require __DIR__ . '/../data/beranda.php';

$saya = wajib_login('admin');
$db = db();
$baseHref = '../'; // aset dan tautan di header/footer di-resolve ke root SORA

$hal = (string) ($_GET['hal'] ?? 'ringkasan');
$daftarHal = ['ringkasan', 'tagihan', 'pembayaran', 'laporan', 'berkas', 'apbd'];
if (!in_array($hal, $daftarHal, true)) {
    $hal = 'ringkasan';
}
$namaHal = [
    'ringkasan'   => 'Ringkasan',
    'tagihan'     => 'Kelola Tagihan',
    'pembayaran'  => 'Pantau Pembayaran',
    'laporan'     => 'Moderasi Laporan',
    'berkas'      => 'Putuskan Berkas',
    'apbd'        => 'Kelola Data APBD',
];

$statusLaporanAdmin = [
    'diterima'    => 'Diterima',
    'diverifikasi'=> 'Diverifikasi',
    'diproses'    => 'Diproses',
    'selesai'     => 'Selesai',
    'ditolak'     => 'Ditolak',
];
$kategoriLaporanAdmin = [
    'pengaduan'  => 'Pengaduan',
    'aspirasi'   => 'Aspirasi',
    'pertanyaan' => 'Pertanyaan',
    'lainnya'    => 'Lainnya',
];
$kelasLaporanAdmin = [
    'diterima'    => 'info',
    'diverifikasi'=> 'pending',
    'diproses'    => 'info',
    'selesai'     => 'berhasil',
    'ditolak'     => 'gagal',
];

$galat = '';
$pesan = '';
$dokumenBaru = null;

// ============================================================
// 1. PROSES AKSI
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = (string) ($_POST['aksi'] ?? '');

    try {
        if ($aksi === 'tambah_tagihan') {
            $idModul = (int) ($_POST['id_modul'] ?? 0);
            $idPengguna = (int) ($_POST['id_pengguna'] ?? 0);
            $pengenal = strtoupper((string) preg_replace('/\s+/', '', trim((string) ($_POST['pengenal'] ?? ''))));
            $periode = trim((string) ($_POST['periode'] ?? ''));
            $total = (float) ($_POST['total'] ?? 0);
            $tempo = (string) ($_POST['jatuh_tempo'] ?? '');

            if (!$idModul || !$idPengguna || $pengenal === '' || $periode === ''
                || $total <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tempo)) {
                throw new RuntimeException('Lengkapi semua kolom tagihan dengan benar.');
            }
            $st = $db->prepare('SELECT 1 FROM modul_tagihan WHERE id_modul = ? AND status_aktif = 1');
            $st->execute([$idModul]);
            if (!$st->fetchColumn()) {
                throw new RuntimeException('Modul tagihan tidak ditemukan.');
            }
            $st = $db->prepare("SELECT 1 FROM pengguna WHERE id_pengguna = ? AND role = 'masyarakat' AND status_akun = 'aktif'");
            $st->execute([$idPengguna]);
            if (!$st->fetchColumn()) {
                throw new RuntimeException('Warga tujuan tidak ditemukan.');
            }

            $db->beginTransaction();
            $next = (int) $db->query('SELECT COALESCE(MAX(id_tagihan), 0) + 1 FROM tagihan')->fetchColumn();
            $nomorBaru = 'SORA-TGH-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $db->prepare('INSERT INTO tagihan
                (id_pengguna, id_modul, dibuat_oleh, nomor_tagihan, pengenal, periode, total_tagihan, jatuh_tempo, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, "belum_bayar")')
                ->execute([$idPengguna, $idModul, $saya['id'], $nomorBaru, $pengenal, $periode, $total, $tempo]);
            $idTagihan = (int) $db->lastInsertId();
            $db->prepare('INSERT INTO komponen_tagihan
                (id_tagihan, nama, jumlah, penerima, tingkat_pemerintahan, urutan)
                VALUES (?, ?, ?, ?, ?, 1)')
                ->execute([$idTagihan, 'Tagihan simulasi', $total, 'Kas daerah', 'kabupaten']);
            $db->commit();
            $pesan = 'Tagihan ' . $nomorBaru . ' berhasil dibuat.';
        } elseif ($aksi === 'status_tagihan') {
            $idTagihan = (int) ($_POST['id_tagihan'] ?? 0);
            $statusBaru = (string) ($_POST['status'] ?? '');
            if (!isset(STATUS_TAGIHAN[$statusBaru]) || in_array($statusBaru, ['menunggu', 'lunas'], true)) {
                throw new RuntimeException('Status tagihan tidak diizinkan.');
            }
            $db->prepare('UPDATE tagihan SET status = ? WHERE id_tagihan = ?')->execute([$statusBaru, $idTagihan]);
            $pesan = 'Status tagihan diperbarui.';
        } elseif ($aksi === 'putuskan_berkas') {
            $idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
            $keputusan = (string) ($_POST['keputusan'] ?? '');
            $catatan = trim((string) ($_POST['catatan'] ?? ''));
            $nomorSurat = trim((string) ($_POST['nomor_surat'] ?? ''));
            $peta = [
                'verifikasi' => 'diverifikasi',
                'setuju'     => 'disetujui',
                'revisi'     => 'revisi',
                'tolak'      => 'ditolak',
            ];
            if (!isset($peta[$keputusan])) {
                throw new RuntimeException('Keputusan tidak dikenal.');
            }
            if (in_array($keputusan, ['revisi', 'tolak'], true) && $catatan === '') {
                throw new RuntimeException('Catatan wajib diisi untuk revisi atau penolakan.');
            }
            $st = $db->prepare('SELECT b.nomor_pengajuan, b.file_hasil_path, j.kode_jenis
                                FROM pengajuan_berkas b JOIN jenis_berkas j ON j.id_jenis = b.id_jenis
                                WHERE b.id_pengajuan = ?');
            $st->execute([$idPengajuan]);
            $berkasLama = $st->fetch();
            if (!$berkasLama) {
                throw new RuntimeException('Pengajuan tidak ditemukan.');
            }
            if ($keputusan === 'setuju' && $nomorSurat === '') {
                $nomorSurat = nomor_surat_berkas($berkasLama['kode_jenis'], $idPengajuan);
            }

            $db->beginTransaction();
            $db->prepare('INSERT INTO persetujuan_berkas (id_pengajuan, id_admin, keputusan, catatan)
                          VALUES (?, ?, ?, ?)')
               ->execute([$idPengajuan, $saya['id'], $keputusan, $catatan !== '' ? $catatan : null]);
            $db->prepare('UPDATE pengajuan_berkas
                          SET status = ?, catatan = ?, nomor_surat = ?, tanggal_selesai = ?,
                              file_hasil_path = CASE WHEN ? = "setuju" THEN file_hasil_path ELSE NULL END
                          WHERE id_pengajuan = ?')
               ->execute([
                   $peta[$keputusan],
                   $keputusan === 'verifikasi' ? null : ($catatan !== '' ? $catatan : null),
                   $keputusan === 'setuju' ? $nomorSurat : null,
                   in_array($keputusan, ['setuju', 'tolak'], true) ? date('Y-m-d H:i:s') : null,
                   $keputusan,
                   $idPengajuan,
               ]);

            if ($keputusan === 'setuju') {
                $p = ambil_pengajuan($db, $berkasLama['nomor_pengajuan']);
                $p['tanggal_selesai'] = date('Y-m-d H:i:s');
                $p['nomor_surat'] = $nomorSurat;
                $dokumenBaru = simpan_pdf_hasil_berkas($db, $p, $nomorSurat);
            }
            $db->commit();
            // PDF lama baru dihapus setelah keputusan tersimpan.
            if ($dokumenBaru) {
                hapus_pdf_hasil_berkas($berkasLama['file_hasil_path']);
            }
            $pesan = $keputusan === 'setuju'
                ? 'Keputusan disimpan dan dokumen PDF berhasil diterbitkan.'
                : 'Keputusan berkas berhasil disimpan.';
        } elseif ($aksi === 'terbitkan_ulang') {
            $idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
            $st = $db->prepare('SELECT b.nomor_pengajuan, b.status, b.nomor_surat, b.file_hasil_path, j.kode_jenis
                                FROM pengajuan_berkas b JOIN jenis_berkas j ON j.id_jenis = b.id_jenis
                                WHERE b.id_pengajuan = ?');
            $st->execute([$idPengajuan]);
            $p = $st->fetch();
            if (!$p || $p['status'] !== 'disetujui') {
                throw new RuntimeException('Pengajuan harus berstatus disetujui untuk menerbitkan dokumen.');
            }
            $nomorSurat = (string) $p['nomor_surat'];
            if ($nomorSurat === '') {
                $nomorSurat = nomor_surat_berkas($p['kode_jenis'], $idPengajuan);
                $db->prepare('UPDATE pengajuan_berkas SET nomor_surat = ? WHERE id_pengajuan = ?')
                   ->execute([$nomorSurat, $idPengajuan]);
            }
            $detail = ambil_pengajuan($db, $p['nomor_pengajuan']);
            $detail['nomor_surat'] = $nomorSurat;
            $dokumenBaru = simpan_pdf_hasil_berkas($db, $detail, $nomorSurat);
            hapus_pdf_hasil_berkas($p['file_hasil_path']); // setelah PDF baru berhasil dibuat
            $pesan = 'Dokumen hasil berhasil diterbitkan ulang.';
        } elseif ($aksi === 'moderasi_laporan') {
            $idLaporan = (int) ($_POST['id_laporan'] ?? 0);
            $statusLaporan = (string) ($_POST['status'] ?? '');
            $catatan = trim((string) ($_POST['catatan'] ?? ''));
            if (!isset($statusLaporanAdmin[$statusLaporan])) {
                throw new RuntimeException('Status laporan tidak dikenal.');
            }
            $db->prepare('UPDATE laporan SET status = ?, catatan_admin = ?, updated_at = NOW() WHERE id_laporan = ?')
               ->execute([$statusLaporan, $catatan !== '' ? $catatan : null, $idLaporan]);
            $pesan = 'Tanggapan laporan berhasil disimpan.';
        } elseif ($aksi === 'simpan_apbd') {
            $tahun = (int) ($_POST['tahun'] ?? 0);
            $tahunBaru = (int) ($_POST['tahun_baru'] ?? 0);
            if ($tahunBaru >= 2000 && $tahunBaru <= 2100) {
                $tahun = $tahunBaru;
            }
            if ($tahun < 2000 || $tahun > 2100) {
                throw new RuntimeException('Tahun APBD tidak valid.');
            }
            $st = $db->prepare('INSERT INTO apbd_data (tahun, kategori, urutan, label, target, realisasi)
                                VALUES (?, ?, ?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE label = VALUES(label), target = VALUES(target), realisasi = VALUES(realisasi)');
            foreach (['pendapatan' => 7, 'belanja' => 8] as $kategori => $jumlahBaris) {
                $post = $_POST[$kategori] ?? [];
                if (!is_array($post)) {
                    $post = [];
                }
                for ($barisKe = 0; $barisKe < $jumlahBaris; $barisKe++) {
                    $baris = $post[$barisKe] ?? [];
                    $label = trim((string) ($baris['label'] ?? ($kategori === 'pendapatan' ? 'Bulan ' . ($barisKe + 1) : 'Urusan ' . ($barisKe + 1))));
                    $target = $baris['target'] ?? 0;
                    $realisasi = $baris['realisasi'] ?? 0;
                    if (!is_numeric($target) || !is_numeric($realisasi)) {
                        throw new RuntimeException('Nilai target dan realisasi harus berupa angka.');
                    }
                    $st->execute([$tahun, $kategori, $barisKe + 1, $label, (float) $target, (float) $realisasi]);
                }
            }
            $pesan = 'Data APBD tahun ' . $tahun . ' berhasil disimpan.';
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }

        header('Location: dashboard.php?hal=' . urlencode($hal) . '&ok=1');
        exit;
    } catch (Throwable $ex) {
        if ($dokumenBaru) {
            hapus_pdf_hasil_berkas($dokumenBaru);
        }
        error_log('Dashboard admin gagal: ' . $ex->getMessage());
        $galat = $ex instanceof RuntimeException ? $ex->getMessage() : 'Perubahan gagal disimpan. Coba lagi.';
    }
}

if (!empty($_GET['ok']) && $pesan === '') {
    $pesan = 'Perubahan berhasil disimpan.';
}

// ============================================================
// 2. DATA UNTUK TAMPILAN
// ============================================================
$modulList = $db->query('SELECT id_modul, kode_modul, nama_modul FROM modul_tagihan ORDER BY id_modul')->fetchAll();
$wargaList = $db->query("SELECT id_pengguna, nama_lengkap, nik FROM pengguna WHERE role = 'masyarakat' ORDER BY nama_lengkap")->fetchAll();

if ($hal === 'ringkasan') {
    $stat = [
        'warga' => (int) $db->query("SELECT COUNT(*) FROM pengguna WHERE role = 'masyarakat'")->fetchColumn(),
        'tagihan_belum' => (int) $db->query("SELECT COUNT(*) FROM tagihan WHERE status = 'belum_bayar'")->fetchColumn(),
        'tagihan_nominal' => (float) $db->query("SELECT COALESCE(SUM(total_tagihan), 0) FROM tagihan WHERE status = 'belum_bayar'")->fetchColumn(),
        'bayar_berhasil' => (int) $db->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'berhasil'")->fetchColumn(),
        'bayar_bulan' => 0,
        'pengajuan' => (int) $db->query('SELECT COUNT(*) FROM pengajuan_berkas')->fetchColumn(),
        'pengajuan_menunggu' => (int) $db->query("SELECT COUNT(*) FROM pengajuan_berkas WHERE status IN ('diajukan','diverifikasi')")->fetchColumn(),
        'laporan_aktif' => (int) $db->query("SELECT COUNT(*) FROM laporan WHERE status IN ('diterima','diverifikasi','diproses')")->fetchColumn(),
    ];
    // Total pembayaran berhasil pada bulan berjalan.
    $stBulan = $db->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE status = 'berhasil' AND waktu_bayar >= ?");
    $stBulan->execute([date('Y-m-01 00:00:00')]);
    $stat['bayar_bulan'] = (float) $stBulan->fetchColumn();

    $st = $db->query('SELECT p.nomor_pengajuan, p.status, j.nama_berkas, u.nama_lengkap
                      FROM pengajuan_berkas p JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
                      JOIN pengguna u ON u.id_pengguna = p.id_pengguna
                      ORDER BY p.id_pengajuan DESC LIMIT 5');
    $pengajuanTerbaru = $st->fetchAll();
    $st = $db->query('SELECT nomor_laporan, judul, status FROM laporan ORDER BY id_laporan DESC LIMIT 5');
    $laporanTerbaru = $st->fetchAll();
} elseif ($hal === 'tagihan') {
    $filterModul = (string) ($_GET['modul'] ?? '');
    $filterStatus = (string) ($_GET['status'] ?? '');
    if (!isset(STATUS_TAGIHAN[$filterStatus])) {
        $filterStatus = '';
    }
    $where = [];
    $nilai = [];
    if ($filterModul) {
        $where[] = 'm.kode_modul = ?';
        $nilai[] = $filterModul;
    }
    if ($filterStatus) {
        $where[] = 't.status = ?';
        $nilai[] = $filterStatus;
    }
    $sql = 'SELECT t.id_tagihan, t.nomor_tagihan, t.pengenal, t.periode, t.total_tagihan, t.jatuh_tempo, t.status,
                   m.nama_modul, u.nama_lengkap
            FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
            LEFT JOIN pengguna u ON u.id_pengguna = t.id_pengguna'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY t.id_tagihan DESC LIMIT 100';
    $st = $db->prepare($sql);
    $st->execute($nilai);
    $daftarTagihan = $st->fetchAll();
} elseif ($hal === 'pembayaran') {
    $filterBayar = (string) ($_GET['status'] ?? '');
    if (!isset(STATUS_BAYAR[$filterBayar])) {
        $filterBayar = '';
    }
    $sql = 'SELECT p.kode_transaksi, p.metode_bayar, p.status, p.jumlah_bayar,
                   COALESCE(p.waktu_bayar, p.created_at) AS waktu, t.nomor_tagihan,
                   m.nama_modul, u.nama_lengkap, b.nomor_bukti
            FROM pembayaran p
            JOIN tagihan t ON t.id_tagihan = p.id_tagihan
            JOIN modul_tagihan m ON m.id_modul = t.id_modul
            LEFT JOIN pengguna u ON u.id_pengguna = p.id_pengguna
            LEFT JOIN bukti_bayar b ON b.id_pembayaran = p.id_pembayaran'
        . ($filterBayar ? ' WHERE p.status = ?' : '')
        . ' ORDER BY p.id_pembayaran DESC LIMIT 100';
    $st = $db->prepare($sql);
    $st->execute($filterBayar ? [$filterBayar] : []);
    $daftarBayar = $st->fetchAll();
} elseif ($hal === 'laporan') {
    $filterLaporan = (string) ($_GET['status'] ?? '');
    if (!isset($statusLaporanAdmin[$filterLaporan])) {
        $filterLaporan = '';
    }
    $sql = 'SELECT l.*, u.nama_lengkap FROM laporan l JOIN pengguna u ON u.id_pengguna = l.id_pengguna'
        . ($filterLaporan ? ' WHERE l.status = ?' : '')
        . ' ORDER BY l.id_laporan DESC LIMIT 100';
    $st = $db->prepare($sql);
    $st->execute($filterLaporan ? [$filterLaporan] : []);
    $daftarLaporan = $st->fetchAll();
} elseif ($hal === 'berkas') {
    $filterBerkas = (string) ($_GET['status'] ?? '');
    if (!isset(STATUS_BERKAS[$filterBerkas])) {
        $filterBerkas = '';
    }
    $sql = 'SELECT p.id_pengajuan, p.nomor_pengajuan, p.status, p.catatan, p.tanggal_pengajuan,
                   p.file_hasil_path, j.nama_berkas, u.nama_lengkap
            FROM pengajuan_berkas p JOIN jenis_berkas j ON j.id_jenis = p.id_jenis
            JOIN pengguna u ON u.id_pengguna = p.id_pengguna'
        . ($filterBerkas ? ' WHERE p.status = ?' : '')
        . ' ORDER BY p.id_pengajuan DESC LIMIT 50';
    $st = $db->prepare($sql);
    $st->execute($filterBerkas ? [$filterBerkas] : []);
    $daftarBerkas = $st->fetchAll();
} elseif ($hal === 'apbd') {
    $tahunList = array_map('intval', array_keys($pendapatan));
    if (!$tahunList) {
        $tahunList = [(int) date('Y')];
    }
    $tahunApbd = (int) ($_GET['tahun'] ?? $tahunList[0]);
    if (!in_array($tahunApbd, $tahunList, true)) {
        $tahunApbd = $tahunList[0];
    }
}

$judul = 'Dashboard Admin | SORA';
$css = ['assets/css/tagihan.css', 'assets/css/berkas.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>

<main class="halaman admin-halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <span>Dashboard Admin</span><?= $hal !== 'ringkasan' ? '/ <span>' . e($namaHal[$hal]) . '</span>' : '' ?>
        </nav>

        <h1>Dashboard Admin</h1>
        <p class="sub">Kelola tagihan, pantau pembayaran, tanggapi laporan warga, putuskan berkas, dan atur data APBD dalam satu tempat.</p>
        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Seluruh data bersifat fiktif dan bukan data resmi pemerintah daerah.</p>

        <?php if ($pesan): ?><p class="info" role="status"><?= e($pesan) ?></p><?php endif; ?>
        <?php if ($galat): ?><p class="galat" role="alert"><?= e($galat) ?></p><?php endif; ?>

        <nav class="admin-nav" aria-label="Menu dashboard">
            <?php foreach ($namaHal as $kunci => $teks): ?>
                <a href="admin/dashboard.php?hal=<?= e($kunci) ?>" class="<?= $kunci === $hal ? 'aktif' : '' ?>" <?= $kunci === $hal ? 'aria-current="page"' : '' ?>><?= e($teks) ?></a>
            <?php endforeach; ?>
        </nav>

        <section class="admin-panel">
        <?php if ($hal === 'ringkasan'): ?>
            <h2>Ringkasan SORA</h2>
            <div class="admin-stat">
                <div><small>Warga terdaftar</small><strong><?= (int) $stat['warga'] ?></strong><em>Akun dengan peran masyarakat</em></div>
                <div><small>Tagihan belum bayar</small><strong><?= (int) $stat['tagihan_belum'] ?></strong><em><?= e(rupiah($stat['tagihan_nominal'])) ?></em></div>
                <div><small>Pembayaran berhasil</small><strong><?= (int) $stat['bayar_berhasil'] ?></strong><em><?= e(rupiah($stat['bayar_bulan'])) ?> bulan ini</em></div>
                <div><small>Pengajuan berkas</small><strong><?= (int) $stat['pengajuan'] ?></strong><em><?= (int) $stat['pengajuan_menunggu'] ?> menunggu keputusan</em></div>
                <div><small>Laporan aktif</small><strong><?= (int) $stat['laporan_aktif'] ?></strong><em>Belum ditangani</em></div>
            </div>

            <div class="admin-dua">
                <div>
                    <h3 class="admin-judul-bagian">Pengajuan Terbaru</h3>
                    <div class="tabel-bungkus">
                        <table class="tabel">
                            <thead><tr><th>Nomor</th><th>Warga</th><th>Jenis</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($pengajuanTerbaru as $p): ?>
                                <tr>
                                    <td><a class="tautan" href="admin/dashboard.php?hal=berkas"><?= e($p['nomor_pengajuan']) ?></a></td>
                                    <td><?= e($p['nama_lengkap']) ?></td>
                                    <td><?= e($p['nama_berkas']) ?></td>
                                    <td><span class="lencana <?= e(kelas_status_berkas($p['status'])) ?>"><?= e(STATUS_BERKAS[$p['status']]) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$pengajuanTerbaru): ?><tr><td colspan="4" class="kosong">Belum ada pengajuan.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div>
                    <h3 class="admin-judul-bagian">Laporan Terbaru</h3>
                    <div class="tabel-bungkus">
                        <table class="tabel">
                            <thead><tr><th>Tiket</th><th>Judul</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($laporanTerbaru as $l): ?>
                                <tr>
                                    <td><a class="tautan" href="admin/dashboard.php?hal=laporan"><?= e($l['nomor_laporan']) ?></a></td>
                                    <td><?= e($l['judul']) ?></td>
                                    <td><span class="lencana <?= e($kelasLaporanAdmin[$l['status']]) ?>"><?= e($statusLaporanAdmin[$l['status']]) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$laporanTerbaru): ?><tr><td colspan="3" class="kosong">Belum ada laporan.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($hal === 'tagihan'): ?>
            <div class="admin-kepala">
                <div>
                    <h2>Kelola Tagihan</h2>
                    <p>Buat tagihan baru untuk warga dan ubah statusnya bila diperlukan.</p>
                </div>
            </div>

            <form method="post" action="admin/dashboard.php?hal=tagihan" class="admin-form admin-form-tambah">
                <?= input_csrf() ?>
                <input type="hidden" name="aksi" value="tambah_tagihan">
                <h3 class="admin-judul-bagian">Tambah Tagihan</h3>
                <div class="admin-grid">
                    <label><span>Modul</span>
                        <select name="id_modul" required>
                            <?php foreach ($modulList as $m): ?>
                                <option value="<?= (int) $m['id_modul'] ?>"><?= e($m['nama_modul']) ?> (<?= e($m['kode_modul']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><span>Warga</span>
                        <select name="id_pengguna" required>
                            <?php foreach ($wargaList as $u): ?>
                                <option value="<?= (int) $u['id_pengguna'] ?>"><?= e($u['nama_lengkap']) ?> Â· <?= e($u['nik']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><span>Pengenal (nopol/NOP/NPWPD)</span>
                        <input type="text" name="pengenal" placeholder="Contoh: B 1234 ABC" required>
                    </label>
                    <label><span>Periode</span>
                        <input type="text" name="periode" placeholder="Contoh: 2026-12" required>
                    </label>
                    <label><span>Total tagihan (Rp)</span>
                        <input type="number" name="total" min="1" step="0.01" placeholder="250000" required>
                    </label>
                    <label><span>Jatuh tempo</span>
                        <input type="date" name="jatuh_tempo" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                    </label>
                </div>
                <div class="aksi-bawah"><button type="submit" class="btn">Buat Tagihan</button></div>
            </form>

            <h3 class="admin-judul-bagian">Daftar Tagihan</h3>
            <form method="get" action="admin/dashboard.php" class="admin-filter">
                <input type="hidden" name="hal" value="tagihan">
                <label>Modul
                    <select name="modul">
                        <option value="">Semua modul</option>
                        <?php foreach ($modulList as $m): ?>
                            <option value="<?= e($m['kode_modul']) ?>" <?= ($filterModul ?? '') === $m['kode_modul'] ? 'selected' : '' ?>><?= e($m['nama_modul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Status
                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach (STATUS_TAGIHAN as $kunci => $teks): ?>
                            <option value="<?= e($kunci) ?>" <?= ($filterStatus ?? '') === $kunci ? 'selected' : '' ?>><?= e($teks) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn abu">Saring</button>
            </form>

            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Nomor</th><th>Warga</th><th>Modul / Pengenal</th><th>Total</th><th>Jatuh tempo</th><th>Status</th><th>Ubah status</th></tr></thead>
                    <tbody>
                    <?php foreach ($daftarTagihan as $t): ?>
                        <tr>
                            <td><strong><?= e($t['nomor_tagihan']) ?></strong></td>
                            <td><?= e($t['nama_lengkap'] ?? '-') ?></td>
                            <td><?= e($t['nama_modul']) ?><small><?= e($t['pengenal']) ?> Â· <?= e($t['periode']) ?></small></td>
                            <td><?= e(rupiah($t['total_tagihan'])) ?></td>
                            <td><?= e(tanggal_id($t['jatuh_tempo'])) ?></td>
                            <td><?= lencana($t['status'] === 'lunas' ? 'berhasil' : ($t['status'] === 'belum_bayar' ? 'pending' : 'gagal'), STATUS_TAGIHAN[$t['status']]) ?></td>
                            <td>
                                <form method="post" action="admin/dashboard.php?hal=tagihan" class="admin-form-sebaris">
                                    <?= input_csrf() ?>
                                    <input type="hidden" name="aksi" value="status_tagihan">
                                    <input type="hidden" name="id_tagihan" value="<?= (int) $t['id_tagihan'] ?>">
                                    <select name="status">
                                        <?php foreach (['belum_bayar', 'dibatalkan', 'kedaluwarsa'] as $kunci): ?>
                                            <option value="<?= e($kunci) ?>" <?= $kunci === $t['status'] ? 'selected' : '' ?>><?= e(STATUS_TAGIHAN[$kunci]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn abu kecil">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$daftarTagihan): ?><tr><td colspan="7" class="kosong">Belum ada tagihan.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($hal === 'pembayaran'): ?>
            <h2>Pantau Pembayaran</h2>
            <p class="catatan">Semua transaksi Midtrans sandbox. Klik bukti untuk melihat bukti bayar simulasi.</p>

            <form method="get" action="admin/dashboard.php" class="admin-filter">
                <input type="hidden" name="hal" value="pembayaran">
                <label>Status
                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach (STATUS_BAYAR as $kunci => $teks): ?>
                            <option value="<?= e($kunci) ?>" <?= ($filterBayar ?? '') === $kunci ? 'selected' : '' ?>><?= e($teks) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn abu">Saring</button>
            </form>

            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Kode transaksi</th><th>Warga / Tagihan</th><th>Metode</th><th>Jumlah</th><th>Waktu</th><th>Status</th><th>Bukti</th></tr></thead>
                    <tbody>
                    <?php foreach ($daftarBayar as $b): ?>
                        <tr>
                            <td><strong><?= e($b['kode_transaksi']) ?></strong></td>
                            <td><?= e($b['nama_lengkap'] ?? '-') ?><small><?= e($b['nama_modul']) ?> Â· <?= e($b['nomor_tagihan']) ?></small></td>
                            <td><?= e(METODE[$b['metode_bayar']][0] ?? $b['metode_bayar']) ?></td>
                            <td><?= e(rupiah($b['jumlah_bayar'])) ?></td>
                            <td><?= e(tanggal_id($b['waktu'], true)) ?></td>
                            <td><?= lencana(kelas_status_bayar($b['status']), STATUS_BAYAR[$b['status']]) ?></td>
                            <td>
                                <?php if ($b['nomor_bukti']): ?>
                                    <a class="tautan" href="bukti.php?kode=<?= urlencode($b['kode_transaksi']) ?>">Bukti</a>
                                    <a class="tautan" href="bukti_pdf.php?kode=<?= urlencode($b['kode_transaksi']) ?>">PDF</a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$daftarBayar): ?><tr><td colspan="7" class="kosong">Belum ada transaksi.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($hal === 'laporan'): ?>
            <h2>Moderasi Laporan</h2>
            <p class="catatan">Tanggapi laporan warga dengan mengubah status dan menulis catatan. Catatan tampil di halaman laporan pemilik.</p>

            <form method="get" action="admin/dashboard.php" class="admin-filter">
                <input type="hidden" name="hal" value="laporan">
                <label>Status
                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($statusLaporanAdmin as $kunci => $teks): ?>
                            <option value="<?= e($kunci) ?>" <?= ($filterLaporan ?? '') === $kunci ? 'selected' : '' ?>><?= e($teks) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn abu">Saring</button>
            </form>

            <?php foreach ($daftarLaporan as $l): ?>
                <article class="admin-kartu-laporan">
                    <div class="admin-kartu-kepala">
                        <div>
                            <strong><?= e($l['nomor_laporan']) ?> Â· <?= e($l['judul']) ?></strong>
                            <small><?= e($l['nama_lengkap']) ?> Â· <?= e($kategoriLaporanAdmin[$l['kategori']] ?? 'Lainnya') ?> Â· <?= e(tanggal_id($l['created_at'])) ?></small>
                        </div>
                        <span class="lencana <?= e($kelasLaporanAdmin[$l['status']]) ?>"><?= e($statusLaporanAdmin[$l['status']]) ?></span>
                    </div>
                    <p class="admin-isi"><?= nl2br(e($l['isi'])) ?></p>
                    <form method="post" action="admin/dashboard.php?hal=laporan" class="admin-form admin-form-penuh">
                        <?= input_csrf() ?>
                        <input type="hidden" name="aksi" value="moderasi_laporan">
                        <input type="hidden" name="id_laporan" value="<?= (int) $l['id_laporan'] ?>">
                        <div class="admin-grid">
                            <label><span>Status baru</span>
                                <select name="status">
                                    <?php foreach ($statusLaporanAdmin as $kunci => $teks): ?>
                                        <option value="<?= e($kunci) ?>" <?= $kunci === $l['status'] ? 'selected' : '' ?>><?= e($teks) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label><span>Catatan untuk warga</span>
                                <input type="text" name="catatan" value="<?= e($l['catatan_admin'] ?? '') ?>" placeholder="Tanggapan admin (opsional)">
                            </label>
                        </div>
                        <div class="aksi-bawah"><button type="submit" class="btn">Simpan Tanggapan</button></div>
                    </form>
                </article>
            <?php endforeach; ?>
            <?php if (!$daftarLaporan): ?><p class="admin-kosong">Belum ada laporan.</p><?php endif; ?>

        <?php elseif ($hal === 'berkas'): ?>
            <h2>Putuskan Berkas</h2>
            <p class="catatan">Periksa data dan lampiran pemohon, lalu pilih keputusan. Status warga akan berubah otomatis.</p>

            <form method="get" action="admin/dashboard.php" class="admin-filter">
                <input type="hidden" name="hal" value="berkas">
                <label>Status
                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach (STATUS_BERKAS as $kunci => $teks): ?>
                            <option value="<?= e($kunci) ?>" <?= ($filterBerkas ?? '') === $kunci ? 'selected' : '' ?>><?= e($teks) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn abu">Saring</button>
            </form>

            <?php foreach ($daftarBerkas as $b):
                $detail = ambil_pengajuan($db, $b['nomor_pengajuan']);
                $data = $detail['data'] ?? [];
            ?>
                <article class="admin-kartu-berkas">
                    <div class="admin-kartu-kepala">
                        <div>
                            <strong><?= e($b['nomor_pengajuan']) ?> Â· <?= e($b['nama_berkas']) ?></strong>
                            <small><?= e($b['nama_lengkap']) ?> Â· diajukan <?= e(tanggal_id($b['tanggal_pengajuan'])) ?></small>
                        </div>
                        <span class="lencana <?= e(kelas_status_berkas($b['status'])) ?>"><?= e(STATUS_BERKAS[$b['status']]) ?></span>
                    </div>

                    <details class="admin-detail">
                        <summary>Lihat data &amp; lampiran</summary>
                        <div class="tinjau-grid">
                            <div><small>Nama</small><strong><?= e($data['nama'] ?? $b['nama_lengkap']) ?></strong></div>
                            <div><small>NIK</small><strong><?= e($data['nik'] ?? '-') ?></strong></div>
                            <div><small>Pekerjaan</small><strong><?= e($data['pekerjaan'] ?? '-') ?></strong></div>
                            <div><small>Keperluan</small><strong><?= e($data['keperluan_sktm'] ?? '-') ?></strong></div>
                            <div><small>Instansi tujuan</small><strong><?= e($data['instansi_tujuan'] ?? '-') ?></strong></div>
                            <div><small>Alamat</small><strong><?= e($data['jalan'] ?? '-') ?></strong></div>
                        </div>
                        <ul class="daftar-dokumen">
                            <?php foreach (($detail['lampiran'] ?? []) as $slot => $l): ?>
                                <li>
                                    <div><span><?= e(strtoupper($slot)) ?></span><small><?= e($l['nama_file']) ?></small></div>
                                    <?php if (is_file(__DIR__ . '/../' . ltrim($l['path'], '/'))): ?>
                                        <a class="tautan" href="pemberkasan/lampiran.php?id=<?= (int) $l['id_lampiran'] ?>" target="_blank" rel="noopener">Lihat</a>
                                    <?php else: ?><strong class="belum">Berkas tidak ada</strong><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            <?php if (!$detail['lampiran']): ?><li><span>Tidak ada lampiran</span></li><?php endif; ?>
                        </ul>
                        <?php if ($b['catatan']): ?><p class="admin-catatan">Catatan terakhir: <?= e($b['catatan']) ?></p><?php endif; ?>
                    </details>

                    <?php if ($b['status'] === 'disetujui'): ?>
                        <div class="admin-hasil">
                            <div>
                                <strong>Dokumen hasil</strong>
                                <small><?= !empty($b['file_hasil_path']) ? 'PDF sudah diterbitkan dan dapat diunduh warga.' : 'Belum diterbitkan.' ?></small>
                            </div>
                            <?php if (!empty($b['file_hasil_path']) && is_file(__DIR__ . '/../' . ltrim($b['file_hasil_path'], '/'))): ?>
                                <a class="tautan" href="pemberkasan/hasil.php?id=<?= (int) $b['id_pengajuan'] ?>" target="_blank" rel="noopener">Lihat PDF</a>
                            <?php endif; ?>
                            <form method="post" action="admin/dashboard.php?hal=berkas" class="admin-form-sebaris">
                                <?= input_csrf() ?>
                                <input type="hidden" name="aksi" value="terbitkan_ulang">
                                <input type="hidden" name="id_pengajuan" value="<?= (int) $b['id_pengajuan'] ?>">
                                <button type="submit" class="btn abu kecil">Terbitkan ulang</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="admin/dashboard.php?hal=berkas" class="admin-form admin-form-penuh">
                        <?= input_csrf() ?>
                        <input type="hidden" name="aksi" value="putuskan_berkas">
                        <input type="hidden" name="id_pengajuan" value="<?= (int) $b['id_pengajuan'] ?>">
                        <div class="admin-grid admin-grid-tiga">
                            <label><span>Keputusan</span>
                                <select name="keputusan" required>
                                    <option value="verifikasi">Verifikasi</option>
                                    <option value="setuju">Setujui</option>
                                    <option value="revisi">Minta revisi</option>
                                    <option value="tolak">Tolak</option>
                                </select>
                            </label>
                            <label><span>Nomor surat (opsional saat setuju)</span>
                                <input type="text" name="nomor_surat" placeholder="Dibuat otomatis bila kosong">
                            </label>
                            <label><span>Catatan (wajib untuk revisi/tolak)</span>
                                <input type="text" name="catatan" value="<?= e($b['catatan'] ?? '') ?>" placeholder="Alasan atau petunjuk untuk pemohon">
                            </label>
                        </div>
                        <div class="aksi-bawah"><button type="submit" class="btn">Simpan Keputusan</button></div>
                    </form>
                </article>
            <?php endforeach; ?>
            <?php if (!$daftarBerkas): ?><p class="admin-kosong">Belum ada pengajuan berkas.</p><?php endif; ?>

        <?php elseif ($hal === 'apbd'): ?>
            <h2>Kelola Data APBD</h2>
            <p class="catatan">Ubah target dan realisasi pendapatan serta belanja per urusan. Grafik di beranda memakai data dari sini.</p>

            <form method="get" action="admin/dashboard.php" class="admin-filter">
                <input type="hidden" name="hal" value="apbd">
                <label>Tahun
                    <select name="tahun">
                        <?php foreach ($tahunList as $t): ?>
                            <option value="<?= (int) $t ?>" <?= (int) $t === $tahunApbd ? 'selected' : '' ?>><?= (int) $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn abu">Pilih</button>
            </form>

            <form method="post" action="admin/dashboard.php?hal=apbd" class="admin-form admin-form-penuh">
                <?= input_csrf() ?>
                <input type="hidden" name="aksi" value="simpan_apbd">
                <input type="hidden" name="tahun" value="<?= (int) $tahunApbd ?>">

                <h3 class="admin-judul-bagian">Pendapatan (miliar rupiah)</h3>
                <div class="admin-tabel-form">
                    <div class="admin-tabel-kepala"><span>Label</span><span>Target</span><span>Realisasi</span></div>
                    <?php for ($barisKe = 0; $barisKe < 7; $barisKe++):
                        $nilai = $pendapatan[(string) $tahunApbd][$barisKe] ?? [0, 0];
                    ?>
                        <div class="admin-tabel-baris">
                            <input type="text" name="pendapatan[<?= $barisKe ?>][label]" value="<?= e($labelSumbu[$barisKe] ?? '') ?>" aria-label="Label pendapatan baris <?= $barisKe + 1 ?>">
                            <input type="number" name="pendapatan[<?= $barisKe ?>][target]" step="0.01" value="<?= e((string) $nilai[0]) ?>" aria-label="Target baris <?= $barisKe + 1 ?>">
                            <input type="number" name="pendapatan[<?= $barisKe ?>][realisasi]" step="0.01" value="<?= e((string) $nilai[1]) ?>" aria-label="Realisasi baris <?= $barisKe + 1 ?>">
                        </div>
                    <?php endfor; ?>
                </div>

                <h3 class="admin-judul-bagian">Belanja per Urusan (miliar rupiah)</h3>
                <div class="admin-tabel-form">
                    <div class="admin-tabel-kepala"><span>Urusan</span><span>Pagu/target</span><span>Realisasi</span></div>
                    <?php for ($barisKe = 0; $barisKe < 8; $barisKe++):
                        $nilai = $belanja[(string) $tahunApbd][$barisKe] ?? [0, 0];
                    ?>
                        <div class="admin-tabel-baris">
                            <input type="text" name="belanja[<?= $barisKe ?>][label]" value="<?= e($namaUrusan[$barisKe] ?? '') ?>" aria-label="Urusan baris <?= $barisKe + 1 ?>">
                            <input type="number" name="belanja[<?= $barisKe ?>][target]" step="0.01" value="<?= e((string) $nilai[0]) ?>" aria-label="Pagu baris <?= $barisKe + 1 ?>">
                            <input type="number" name="belanja[<?= $barisKe ?>][realisasi]" step="0.01" value="<?= e((string) $nilai[1]) ?>" aria-label="Realisasi urusan baris <?= $barisKe + 1 ?>">
                        </div>
                    <?php endfor; ?>
                </div>

                <label class="admin-tahun-baru">Tahun baru (opsional)
                    <input type="number" name="tahun_baru" min="2000" max="2100" placeholder="Contoh: 2027">
                    <small>Isi untuk membuat tahun baru dengan data kosong. Data kosong akan otomatis diisi label bawaan.</small>
                </label>

                <div class="aksi-bawah"><button type="submit" class="btn">Simpan Data APBD</button></div>
            </form>
        <?php endif; ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>