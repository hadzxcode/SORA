<?php
// Tagihan Terpadu: pilih jenis tagihan dan lihat tagihan yang tertaut ke akun.
// Tabel memakai paginasi 5 baris. Navigasi dimuat lewat AJAX agar halaman tidak bergeser.
require_once __DIR__ . '/includes/sesi.php';
require_once __DIR__ . '/includes/bayar.php';

$saya = wajib_login();
$db = db();

if (!defined('BARIS_PER_HAL')) {
    define('BARIS_PER_HAL', 5);
}

// Filter status dan urutan dipilih pengguna; nilainya dibatasi daftar yang diizinkan.
$statusFilter = (string) ($_GET['status'] ?? 'semua');
if ($statusFilter !== 'semua' && !isset(STATUS_TAGIHAN[$statusFilter])) {
    $statusFilter = 'semua';
}
$urutan = (string) ($_GET['urutan'] ?? 'default');
$aturanUrut = [
    'default'     => "(t.status = 'belum_bayar') DESC, t.jatuh_tempo ASC",
    'jumlah_desc' => 't.total_tagihan DESC, t.jatuh_tempo ASC',
    'jumlah_asc'  => 't.total_tagihan ASC, t.jatuh_tempo ASC',
    'tempo_asc'   => 't.jatuh_tempo ASC',
    'tempo_desc'  => 't.jatuh_tempo DESC',
    'modul_asc'   => 'm.nama_modul ASC, t.jatuh_tempo ASC',
    'status_asc'  => "(t.status = 'belum_bayar') DESC, t.jatuh_tempo ASC",
    'status_desc' => "(t.status = 'lunas') DESC, t.jatuh_tempo DESC",
];
if (!isset($aturanUrut[$urutan])) {
    $urutan = 'default';
}

$where = 't.id_pengguna = ?';
$nilai = [$saya['id']];
if ($statusFilter !== 'semua') {
    $where .= ' AND t.status = ?';
    $nilai[] = $statusFilter;
}

$st = $db->prepare('SELECT COUNT(*) FROM tagihan t WHERE ' . $where);
$st->execute($nilai);
$totalTagihan = (int) $st->fetchColumn();
$jumlahHal = max(1, (int) ceil($totalTagihan / BARIS_PER_HAL));
$hal = min(max(1, (int) ($_GET['hal'] ?? 1)), $jumlahHal);
$awal = ($hal - 1) * BARIS_PER_HAL;

$st = $db->prepare('SELECT t.nomor_tagihan, t.pengenal, t.periode, t.total_tagihan, t.jatuh_tempo, t.status, m.kode_modul, m.nama_modul
                    FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                    WHERE ' . $where . '
                    ORDER BY ' . $aturanUrut[$urutan] . '
                    LIMIT ' . BARIS_PER_HAL . ' OFFSET ' . $awal);
$st->execute($nilai);
$milik = $st->fetchAll();

// Baris satu tagihan (dipakai halaman penuh dan jawaban AJAX).
if (!function_exists('baris_tagihan')) {
function baris_tagihan(array $r): string
{
    $halaman = HALAMAN_MODUL[$r['kode_modul']] ?? 'segera.php';
    $lewat = $r['status'] === 'belum_bayar' && $r['jatuh_tempo'] < date('Y-m-d');
    $lencana = $lewat
        ? lencana('gagal', 'Lewat jatuh tempo')
        : lencana($r['status'] === 'lunas' ? 'berhasil' : ($r['status'] === 'belum_bayar' ? 'pending' : 'gagal'), STATUS_TAGIHAN[$r['status']]);
    $aksi = $r['status'] === 'belum_bayar'
        ? '<a class="tautan" href="' . e($halaman) . '?langkah=2&amp;t=' . urlencode($r['nomor_tagihan']) . '">Bayar</a>'
        : '<a class="tautan" href="riwayat.php">Riwayat</a>';

    return '<tr>'
        . '<td><strong>' . e($r['nama_modul']) . '</strong><small>' . e($r['pengenal']) . ' · ' . e($r['periode']) . '</small></td>'
        . '<td>' . e(tanggal_id($r['jatuh_tempo'])) . '</td>'
        . '<td>' . e(rupiah($r['total_tagihan'])) . '</td>'
        . '<td>' . $lencana . '</td>'
        . '<td>' . $aksi . '</td>'
        . '</tr>';
}
}

if (!function_exists('isi_tabel')) {
function isi_tabel(array $milik): string
{
    if (!$milik) {
        return '<tr><td colspan="5" class="kosong">Belum ada tagihan yang tertaut ke akun Anda. Cari tagihan dengan memilih jenis di atas.</td></tr>';
    }
    $html = '';
    foreach ($milik as $r) {
        $html .= baris_tagihan($r);
    }
    return $html;
}
}

// Navigasi selalu menampilkan dua tombol; yang berada di batas halaman dinonaktifkan.
if (!function_exists('navigasi_tagihan')) {
function navigasi_tagihan(int $hal, int $jumlahHal, int $totalTagihan, string $urutan = 'default', string $status = 'semua'): string
{
    if ($jumlahHal <= 1) {
        return '';
    }
    $param = '&urutan=' . urlencode($urutan) . '&status=' . urlencode($status);
    $sebelumnya = $hal > 1
        ? '<a class="btn abu" href="tagihan.php?hal=' . ($hal - 1) . $param . '#tagihan-tabel">← Sebelumnya</a>'
        : '<span class="btn abu dinonaktifkan" aria-disabled="true">← Sebelumnya</span>';
    $berikutnya = $hal < $jumlahHal
        ? '<a class="btn" href="tagihan.php?hal=' . ($hal + 1) . $param . '#tagihan-tabel">Berikutnya →</a>'
        : '<span class="btn dinonaktifkan" aria-disabled="true">Berikutnya →</span>';

    return '<nav class="halaman-nav" aria-label="Navigasi halaman tagihan">'
        . $sebelumnya
        . '<span class="keterangan">Halaman ' . $hal . ' dari ' . $jumlahHal . ' · ' . $totalTagihan . ' tagihan</span>'
        . $berikutnya
        . '</nav>';
}
}

// Permintaan AJAX: kirim hanya isi tabel dan navigasi, tanpa seluruh halaman.
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'    => true,
        'hal'   => $hal,
        'total' => $totalTagihan,
        'baris' => isi_tabel($milik),
        'nav'   => navigasi_tagihan($hal, $jumlahHal, $totalTagihan, $urutan, $statusFilter),
    ]);
    exit;
}

// [kode modul, nama, keterangan, ikon]
$daftarModul = [
    ['PKB', 'PKB', 'Nomor polisi', 'mobil'],
    ['PBB', 'PBB-P2', 'NOP', 'rumah'],
    ['PAJAK_USAHA', 'Pajak Usaha', 'NPWPD', 'kartu'],
    ['PAJAK_REKLAME', 'Pajak Reklame', 'Nomor izin', 'file'],
    ['ETILANG', 'e-Tilang', 'Kode tilang', 'kalender'],
    ['BPJS', 'BPJS Kesehatan', 'Nomor peserta', 'hati'],
];

$judul = 'Tagihan Terpadu | SORA';
$css = 'assets/css/tagihan.css';
require __DIR__ . '/includes/header.php';
?>

<main class="halaman">
    <div class="wadah">
        <nav class="remah" aria-label="Jejak halaman">
            <a href="index.php">Home</a>/ <span>Tagihan Terpadu</span>
        </nav>

        <h1>Tagihan Terpadu</h1>
        <p class="sub">Cek dan bayar tagihan daerah dari satu tempat. Pilih jenis tagihan, atau lihat tagihan yang sudah tertaut ke akun Anda.</p>

        <p class="banner-simulasi" role="note"><?= ikon('peringatan') ?>Mode simulasi. Pembayaran memakai Midtrans sandbox. Tidak ada uang sungguhan yang berpindah, dan semua tagihan serta nominal bersifat fiktif.</p>

        <div class="modul">
            <?php foreach ($daftarModul as [$kode, $nama, $ket, $ikon]): ?>
                <a href="<?= e(HALAMAN_MODUL[$kode] ?? 'segera.php') ?>">
                    <?= ikon($ikon) ?>
                    <span><strong><?= e($nama) ?></strong><small><?= isset(HALAMAN_MODUL[$kode]) ? 'Cari dengan ' . e(strtolower($ket)) : 'Segera hadir' ?></small></span>
                </a>
            <?php endforeach; ?>
        </div>

        <h2 class="bagian">Tagihan Anda</h2>

        <div class="filter-tagihan">
            <label>Status
                <select id="filter-status">
                    <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua status</option>
                    <?php foreach (STATUS_TAGIHAN as $kode => $nama): ?>
                        <option value="<?= e($kode) ?>" <?= $statusFilter === $kode ? 'selected' : '' ?>><?= e($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Urutkan
                <select id="filter-urutan">
                    <option value="default" <?= $urutan === 'default' ? 'selected' : '' ?>>Belum bayar dulu</option>
                    <option value="jumlah_desc" <?= $urutan === 'jumlah_desc' ? 'selected' : '' ?>>Nominal terbanyak</option>
                    <option value="jumlah_asc" <?= $urutan === 'jumlah_asc' ? 'selected' : '' ?>>Nominal tersedikit</option>
                    <option value="tempo_asc" <?= $urutan === 'tempo_asc' ? 'selected' : '' ?>>Jatuh tempo terdekat</option>
                    <option value="tempo_desc" <?= $urutan === 'tempo_desc' ? 'selected' : '' ?>>Jatuh tempo terjauh</option>
                    <option value="modul_asc" <?= $urutan === 'modul_asc' ? 'selected' : '' ?>>Nama tagihan A–Z</option>
                    <option value="status_desc" <?= $urutan === 'status_desc' ? 'selected' : '' ?>>Lunas dulu</option>
                </select>
            </label>
            <span class="keterangan" id="info-filter">Total <?= $totalTagihan ?> tagihan</span>
        </div>

        <div class="tabel-bungkus" id="tagihan-tabel" style="margin-top:12px">
            <table class="tabel">
                <thead>
                    <tr><th>Tagihan</th><th>Jatuh tempo</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody id="baris-tagihan"><?= isi_tabel($milik) ?></tbody>
            </table>
        </div>
        <div id="halaman-nav-wadah"><?= navigasi_tagihan($hal, $jumlahHal, $totalTagihan, $urutan, $statusFilter) ?></div>

        <p class="catatan"><a href="riwayat.php" class="tautan" style="color:var(--biru);font-weight:600">Lihat riwayat pembayaran</a></p>
    </div>
</main>

<script>
(function () {
    const wadah = document.getElementById('halaman-nav-wadah');
    const tubuh = document.getElementById('baris-tagihan');
    const pilihStatus = document.getElementById('filter-status');
    const pilihUrutan = document.getElementById('filter-urutan');
    const infoFilter = document.getElementById('info-filter');
    if (!wadah || !tubuh || !pilihStatus || !pilihUrutan) return;

    function alamat(hal) {
        return 'tagihan.php?hal=' + hal
            + '&urutan=' + encodeURIComponent(pilihUrutan.value)
            + '&status=' + encodeURIComponent(pilihStatus.value);
    }

    async function muat(hal, perbaruiAlamat) {
        try {
            const jawaban = await fetch(alamat(hal) + '&ajax=1', {
                headers: { 'X-Requested-With': 'fetch' }
            });
            if (!jawaban.ok) throw new Error('HTTP ' + jawaban.status);
            const data = await jawaban.json();
            if (!data.ok) throw new Error('gagal');

            // Hanya data yang berganti; posisi halaman tidak disentuh.
            tubuh.innerHTML = data.baris;
            wadah.innerHTML = data.nav;
            if (infoFilter) infoFilter.textContent = 'Total ' + data.total + ' tagihan';
            if (perbaruiAlamat) {
                history.pushState({
                    hal: data.hal,
                    urutan: pilihUrutan.value,
                    status: pilihStatus.value
                }, '', alamat(data.hal));
            }
        } catch (err) {
            // Cadangan bila AJAX gagal: muat halaman biasa.
            location.href = alamat(hal);
        }
    }

    document.addEventListener('click', function (acara) {
        const tautan = acara.target.closest('#halaman-nav-wadah a');
        if (!tautan) return;
        acara.preventDefault();
        const url = new URL(tautan.href);
        muat(Number(url.searchParams.get('hal')) || 1, true);
    });

    pilihStatus.addEventListener('change', function () { muat(1, true); });
    pilihUrutan.addEventListener('change', function () { muat(1, true); });

    addEventListener('popstate', function (acara) {
        const keadaan = acara.state || {};
        if (keadaan.urutan) pilihUrutan.value = keadaan.urutan;
        if (keadaan.status) pilihStatus.value = keadaan.status;
        muat(keadaan.hal || 1, false);
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
