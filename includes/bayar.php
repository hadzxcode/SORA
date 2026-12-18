<?php
// Bahan bersama halaman tagihan, pembayaran, bukti, dan riwayat.
require_once __DIR__ . '/../config/midtrans.php';

const METODE = [
    'virtual_account' => ['Virtual account', 'ATM, mobile banking, atau internet banking'],
    'qris'            => ['QRIS', 'Pindai kode QR dengan aplikasi pembayaran apa pun'],
    'transfer_bank'   => ['Transfer bank', 'Transfer ke rekening tujuan dengan kode unik'],
    'ewallet'         => ['E-wallet', 'Bayar dari dompet digital'],
    'credit_card'     => ['Kartu kredit/debit', 'Visa, Mastercard, atau kartu debit'],
    // Transaksi baru: metode dipilih di popup Snap, bukan di form SORA.
    'midtrans'        => ['Midtrans Snap', 'Metode dipilih di halaman pembayaran Midtrans'],
];

const STATUS_TAGIHAN = [
    'belum_bayar' => 'Belum bayar',
    'menunggu'    => 'Menunggu pembayaran',
    'lunas'       => 'Lunas',
    'kedaluwarsa' => 'Kedaluwarsa',
    'dibatalkan'  => 'Dibatalkan',
];

const STATUS_BAYAR = [
    'berhasil'    => 'Berhasil',
    'pending'     => 'Pending',
    'gagal'       => 'Gagal',
    'kedaluwarsa' => 'Kedaluwarsa',
    'dibatalkan'  => 'Dibatalkan',
];

// Halaman pembayaran tiap modul. Modul yang belum jadi mengarah ke segera.php
const HALAMAN_MODUL = [
    'PKB'          => 'pkb.php',
    'ETILANG'      => 'etilang.php',
    'BPJS'         => 'bpjs.php',
    'PAJAK_USAHA'  => 'pajak_usaha.php',
    'PAJAK_REKLAME'=> 'pajak_reklame.php',
    'PBB'          => 'pbb.php',
];

// Penjelasan aliran dana (bersifat simulasi, rujukan perlu diverifikasi sebelum submit: Keputusan #13)
const ALIRAN_DANA = [
    'PKB' => [
        'Pemegang kewenangan' => 'Provinsi; kabupaten/kota menerima opsen 66% dari PKB terutang sejak 5 Januari 2025',
        'Aliran dana'         => 'Pokok ke provinsi, opsen ke kabupaten/kota',
        'Kaitan dengan APBD'  => 'Opsen menjadi pendapatan pajak daerah',
    ],
    'ETILANG' => [
        'Pemegang kewenangan' => 'Pusat (Kejaksaan, Kepolisian, MA)',
        'Aliran dana'         => 'Kas Negara sebagai PNBP, dibagi menurut PER-2/PB/2026',
        'Kaitan dengan APBD'  => 'Bukan pendapatan APBD',
    ],
    'BPJS' => [
        'Pemegang kewenangan' => 'Pusat (BPJS Kesehatan)',
        'Aliran dana'         => 'Dana jaminan sosial',
        'Kaitan dengan APBD'  => 'Bukan pendapatan APBD',
    ],
    'PAJAK_USAHA' => [
        'Pemegang kewenangan' => 'Kabupaten/kota',
        'Aliran dana'         => 'Kas daerah kabupaten/kota',
        'Kaitan dengan APBD'  => 'Pendapatan APBD (pajak daerah)',
    ],
    'PAJAK_REKLAME' => [
        'Pemegang kewenangan' => 'Kabupaten/kota',
        'Aliran dana'         => 'Kas daerah kabupaten/kota',
        'Kaitan dengan APBD'  => 'Pendapatan APBD (pajak daerah)',
    ],
    'PBB' => [
        'Pemegang kewenangan' => 'Kabupaten/kota (PBB-P2)',
        'Aliran dana'         => 'Kas daerah kabupaten/kota',
        'Kaitan dengan APBD'  => 'Pendapatan APBD (pajak daerah)',
    ],
];

function lencana(string $kelas, string $teks): string
{
    return '<span class="lencana ' . e($kelas) . '">' . e($teks) . '</span>';
}

// Tagihan lengkap dengan komponen dan data rinci (JSON), atau null bila tidak ada
function ambil_tagihan(PDO $db, string $nomor): ?array
{
    $st = $db->prepare('SELECT t.*, m.kode_modul, m.nama_modul FROM tagihan t
                        JOIN modul_tagihan m ON m.id_modul = t.id_modul WHERE t.nomor_tagihan = ?');
    $st->execute([$nomor]);
    $t = $st->fetch();
    if (!$t) {
        return null;
    }
    $t['rinci'] = json_decode($t['data_rinci'] ?? '{}', true) ?: [];

    $k = $db->prepare('SELECT nama, jumlah, penerima, tingkat_pemerintahan FROM komponen_tagihan
                       WHERE id_tagihan = ? ORDER BY urutan');
    $k->execute([$t['id_tagihan']]);
    $t['komponen'] = $k->fetchAll();
    return $t;
}

function label_tagihan(array $t): string
{
    if ($t['kode_modul'] === 'PKB') {
        return 'PKB · ' . ($t['rinci']['nomor_polisi'] ?? $t['pengenal']) . ' · masa pajak ' . $t['periode'];
    }
    if ($t['kode_modul'] === 'ETILANG') {
        return 'Denda E-Tilang · No. ' . ($t['rinci']['nomor_tilang'] ?? $t['pengenal']);
    }
    if ($t['kode_modul'] === 'BPJS') {
        return 'Iuran BPJS Kesehatan · Kartu ' . $t['pengenal'] . ' · ' . $t['periode'];
    }
    if ($t['kode_modul'] === 'PAJAK_USAHA') {
        return 'PBJT makanan dan minuman · NPWPD ' . ($t['rinci']['npwpd'] ?? $t['pengenal']) . ' · ' . $t['periode'];
    }
    if ($t['kode_modul'] === 'PAJAK_REKLAME') {
        return 'Pajak Reklame · Izin ' . ($t['rinci']['nomor_izin'] ?? $t['pengenal']) . ' · ' . $t['periode'];
    }
    if ($t['kode_modul'] === 'PBB') {
        return 'PBB-P2 · NOP ' . ($t['rinci']['nop'] ?? $t['pengenal']) . ' · ' . $t['periode'];
    }
    return $t['nama_modul'] . ' · ' . $t['pengenal'];
}

// Tagihan hanya boleh dibuka dan dibayar oleh pemiliknya
function boleh_akses(array $t, int $idPengguna): bool
{
    return (int) $t['id_pengguna'] === $idPengguna;
}

// Baris komponen + total
function rincian(array $komponen, float|string $total): string
{
    $h = '<div class="rincian">';
    foreach ($komponen as $k) {
        // "Iuran Oktober 2026 (3 x Rp 100.000)": isi kurung turun jadi keterangan kecil
        $nama = preg_match('/^(.*?) \((.*)\)$/', $k['nama'], $m) ? e($m[1]) . '<small>' . e($m[2]) . '</small>' : e($k['nama']);
        $h .= '<div class="baris-rp"><span>' . $nama . '</span><strong>' . rupiah($k['jumlah']) . '</strong></div>';
    }
    return $h . '<div class="baris-rp total"><span>Total</span><strong>' . rupiah($total) . '</strong></div></div>';
}

function kotak_aliran(string $kodeModul): string
{
    $isi = ALIRAN_DANA[$kodeModul] ?? null;
    if (!$isi) {
        return '';
    }
    $h = '<aside class="panel"><h2>Ke mana pembayaran ini mengalir?</h2>';
    foreach ($isi as $judul => $teks) {
        $h .= '<div class="butir"><span>' . e($judul) . '</span><strong>' . e($teks) . '</strong></div>';
    }
    $rujukan = $kodeModul === 'BPJS' ? 'UU 24/2011 tentang BPJS' : 'UU 1/2022 tentang HKPD, PP 35/2023, PER-2/PB/2026';
    return $h . '<p class="kecil">Penjelasan bersifat simulasi. Rujukan: ' . $rujukan . '.</p></aside>';
}

function kelas_status_bayar(string $status): string
{
    return ['berhasil' => 'berhasil', 'pending' => 'pending', 'gagal' => 'gagal', 'kedaluwarsa' => 'gagal'][$status] ?? 'netral';
}

// Dipanggil langkah 3 tiap modul: mulai Snap lalu arahkan ke halaman checkout.
function mulai_checkout_midtrans(PDO $db, string $nomor, int $idPengguna, string &$galat): void
{
    try {
        $hasil = bayar_midtrans($db, $nomor, $idPengguna);
        if (!$hasil) {
            $galat = 'Tagihan ini tidak dapat dibayar karena sudah lunas atau sedang diproses.';
            return;
        }
        $_SESSION['snap_' . $hasil['kode']] = $hasil['token'];
        if (!empty($hasil['redirect_url'])) {
            $_SESSION['snap_url_' . $hasil['kode']] = $hasil['redirect_url'];
        }
        header('Location: ' . rtrim(sora_base_url(), '/') . '/midtrans/checkout.php?k=' . urlencode($hasil['kode']));
        exit;
    } catch (Throwable $ex) {
        error_log('Midtrans checkout gagal: ' . $ex->getMessage());
        $galat = 'Pembayaran Midtrans belum dapat dimulai. Periksa koneksi lalu coba lagi.';
    }
}

// Terbitkan bukti setelah pembayaran benar-benar berhasil (dipanggil midtrans_proses).
function terbitkan_bukti(PDO $db, int $idBayar): void
{
    $ada = $db->prepare('SELECT 1 FROM bukti_bayar WHERE id_pembayaran = ?');
    $ada->execute([$idBayar]);
    if ($ada->fetchColumn()) {
        return;
    }
    $db->prepare('INSERT INTO bukti_bayar (id_pembayaran, nomor_bukti, kode_verifikasi) VALUES (?, ?, ?)')
       ->execute([$idBayar, 'SORA-BKT-' . str_pad((string) $idBayar, 6, '0', STR_PAD_LEFT),
                  implode('-', str_split(strtoupper(bin2hex(random_bytes(6))), 4))]);
}

// Mulai pembayaran Midtrans Snap: catat pembayaran pending, kunci tagihan, minta Snap token.
// Mengembalikan ['kode' => order_id, 'token' => snap token, 'redirect_url' => ...] atau null bila tagihan tak layak.
function bayar_midtrans(PDO $db, string $nomorTagihan, int $idPengguna): ?array
{
    $db->beginTransaction();
    try {
        $st = $db->prepare("SELECT t.id_tagihan, t.pengenal, t.total_tagihan, m.nama_modul
                            FROM tagihan t JOIN modul_tagihan m ON m.id_modul = t.id_modul
                            WHERE t.nomor_tagihan = ? AND t.id_pengguna = ?
                              AND t.status IN ('belum_bayar', 'menunggu') FOR UPDATE");
        $st->execute([$nomorTagihan, $idPengguna]);
        $t = $st->fetch();
        if (!$t) {
            $db->rollBack();
            return null;
        }

        // Pembayaran lama yang belum selesai dibatalkan agar tidak ada dua transaksi aktif.
        $db->prepare("UPDATE pembayaran SET status = 'dibatalkan' WHERE id_tagihan = ? AND status = 'pending'")
           ->execute([$t['id_tagihan']]);

        $kode = 'TRX-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $db->prepare("INSERT INTO pembayaran (id_tagihan, id_pengguna, kode_transaksi, metode_bayar, jumlah_bayar, status)
                      VALUES (?, ?, ?, 'midtrans', ?, 'pending')")
           ->execute([$t['id_tagihan'], $idPengguna, $kode, $t['total_tagihan']]);

        $db->prepare("UPDATE tagihan SET status = 'menunggu' WHERE id_tagihan = ?")
           ->execute([$t['id_tagihan']]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }

    $u = $db->prepare('SELECT nama_lengkap, email, no_hp FROM pengguna WHERE id_pengguna = ?');
    $u->execute([$idPengguna]);
    $p = $u->fetch() ?: [];

    $jumlah = (int) round((float) $t['total_tagihan']);
    // Midtrans membatasi nama item maksimal 50 karakter.
    $namaItem = substr($t['nama_modul'] . ' - ' . $t['pengenal'], 0, 50);
    $payload = [
        'transaction_details' => [
            'order_id'     => $kode,
            'gross_amount' => $jumlah,
        ],
        'customer_details' => [
            'first_name' => $p['nama_lengkap'] ?? 'Warga SORA',
            'email'      => $p['email'] ?? 'warga@sora.test',
            'phone'      => $p['no_hp'] ?? '',
        ],
        'item_details' => [[
            'id'       => $nomorTagihan,
            'name'     => $namaItem,
            'price'    => $jumlah,
            'quantity' => 1,
        ]],
        // enabled_payments sengaja tidak diisi: pengguna memilih di popup Snap.
        'notifications' => ['url' => midtrans_notification_url()],
    ];

    try {
        $snap = midtrans_snap_token($payload);
    } catch (Throwable $ex) {
        // Gagal membuat transaksi: kembalikan tagihan agar bisa dicoba lagi.
        $db->prepare("UPDATE pembayaran SET status = 'gagal' WHERE kode_transaksi = ?")->execute([$kode]);
        $db->prepare("UPDATE tagihan SET status = 'belum_bayar' WHERE id_tagihan = ?")->execute([$t['id_tagihan']]);
        error_log('Gagal membuat Snap token untuk ' . $kode . ': ' . $ex->getMessage());
        throw $ex;
    }

    return [
        'kode'         => $kode,
        'token'        => $snap['token'],
        'redirect_url' => $snap['redirect_url'] ?? null,
    ];
}

// Siapkan checkout saat halaman "Bayar sekarang" dibuka: pakai kembali transaksi
// pending yang token-nya masih ada di sesi, atau buat yang baru. Token disimpan di sesi.
function siap_checkout_midtrans(PDO $db, string $nomor, int $idPengguna): ?array
{
    $st = $db->prepare("SELECT p.kode_transaksi FROM pembayaran p
                        JOIN tagihan t ON t.id_tagihan = p.id_tagihan
                        WHERE t.nomor_tagihan = ? AND p.id_pengguna = ? AND p.status = 'pending'
                        ORDER BY p.id_pembayaran DESC LIMIT 1");
    $st->execute([$nomor, $idPengguna]);
    $kode = (string) $st->fetchColumn();
    if ($kode !== '' && !empty($_SESSION['snap_' . $kode])) {
        return [
            'kode'         => $kode,
            'token'        => $_SESSION['snap_' . $kode],
            'redirect_url' => $_SESSION['snap_url_' . $kode] ?? null,
        ];
    }

    $hasil = bayar_midtrans($db, $nomor, $idPengguna);
    if ($hasil) {
        $_SESSION['snap_' . $hasil['kode']] = $hasil['token'];
        if (!empty($hasil['redirect_url'])) {
            $_SESSION['snap_url_' . $hasil['kode']] = $hasil['redirect_url'];
        }
    }
    return $hasil;
}

// Proses notifikasi Midtrans (webhook) atau hasil cek status dengan mengunci baris transaksi.
function midtrans_proses(PDO $db, array $n): array
{
    $orderId = (string) ($n['order_id'] ?? '');
    $db->beginTransaction();
    try {
        $st = $db->prepare('SELECT p.id_pembayaran, p.id_tagihan, p.jumlah_bayar, p.status
                            FROM pembayaran p WHERE p.kode_transaksi = ? FOR UPDATE');
        $st->execute([$orderId]);
        $p = $st->fetch();
        if (!$p) {
            $db->rollBack();
            return ['ok' => false, 'pesan' => 'Transaksi tidak ditemukan.'];
        }

        $jumlahNotifikasi = filter_var((string) ($n['gross_amount'] ?? ''), FILTER_VALIDATE_FLOAT);
        if ($jumlahNotifikasi === false || abs((float) $jumlahNotifikasi - round((float) $p['jumlah_bayar'])) > 0.01) {
            $db->rollBack();
            return ['ok' => false, 'pesan' => 'Jumlah transaksi tidak sesuai.'];
        }
        if ($p['status'] === 'berhasil') {
            $db->commit();
            return ['ok' => true, 'pembayaran' => 'berhasil', 'tagihan' => 'lunas', 'pesan' => 'Sudah diproses.'];
        }

        [$bayar, $tagihan, $sukses] = midtrans_petakan_status(
            (string) ($n['transaction_status'] ?? ''),
            (string) ($n['fraud_status'] ?? '')
        );
        $waktu = $sukses ? ((string) ($n['transaction_time'] ?? '') ?: date('Y-m-d H:i:s')) : null;
        $db->prepare("UPDATE pembayaran SET status = ?, waktu_bayar = COALESCE(waktu_bayar, ?) WHERE id_pembayaran = ?")
           ->execute([$bayar, $waktu, $p['id_pembayaran']]);
        // Transaksi lama yang kedaluwarsa/batal tidak boleh membuka lagi tagihan yang sudah lunas.
        $db->prepare("UPDATE tagihan SET status = ? WHERE id_tagihan = ? AND status <> 'lunas'")
           ->execute([$tagihan, $p['id_tagihan']]);
        if ($sukses) {
            terbitkan_bukti($db, (int) $p['id_pembayaran']);
        }
        $db->commit();

        return ['ok' => true, 'pembayaran' => $bayar, 'tagihan' => $tagihan];
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $ex;
    }
}

// Batalkan hanya pembayaran pending milik pengguna, dengan kunci untuk mencegah balapan webhook.
function midtrans_batalkan(PDO $db, string $kode, int $idPengguna): bool
{
    $db->beginTransaction();
    try {
        $st = $db->prepare("SELECT id_tagihan FROM pembayaran
                            WHERE kode_transaksi = ? AND id_pengguna = ? AND status = 'pending'
                            FOR UPDATE");
        $st->execute([$kode, $idPengguna]);
        $idTagihan = $st->fetchColumn();
        if (!$idTagihan) {
            $db->rollBack();
            return false;
        }

        $ubah = $db->prepare("UPDATE pembayaran SET status = 'dibatalkan'
                              WHERE kode_transaksi = ? AND id_pengguna = ? AND status = 'pending'");
        $ubah->execute([$kode, $idPengguna]);
        if ($ubah->rowCount() !== 1) {
            $db->rollBack();
            return false;
        }
        $db->prepare("UPDATE tagihan SET status = 'belum_bayar'
                      WHERE id_tagihan = ? AND status = 'menunggu'")
           ->execute([$idTagihan]);
        $db->commit();
        return true;
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $ex;
    }
}