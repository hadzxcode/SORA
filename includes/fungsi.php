<?php
// Amankan teks sebelum ditampilkan
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// Gambar ikon (SVG). Pakai: ikon('lonceng')
function ikon(string $nama): string
{
    $bentuk = [
        'gembok'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'surel'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'telepon'  => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'rumah'    => '<path d="M3 11 12 3l9 8v10h-6v-6H9v6H3z"/>',
        'lonceng'  => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        'orang'    => '<circle cx="12" cy="8" r="4" fill="currentColor" stroke="none"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z" fill="currentColor" stroke="none"/>',
        'chat'     => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'kartu'    => '<rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-5M12 8h.01"/>',
        'hati'     => '<path d="M20.8 4.6a5.500 5.500 0 0 0-7.8 0L12 5.700l-1.1-1.1a5.500 5.500 0 0 0-7.8 7.8L12 21.200l8.800-8.800a5.500 5.500 0 0 0 0-7.800z"/>',
        'daftar'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13l1 1 2-2M8 18l1 1 2-2M14 13h2M14 18h2"/>',
        'medali'   => '<circle cx="12" cy="9" r="7"/><path d="M8.500 15 7 22l5-3 5 3-1.500-7"/>',
        'kalender' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'peringatan' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'mobil'      => '<path d="M5 17H3v-5l2-5h14l2 5v5h-2"/><circle cx="7.500" cy="17" r="2"/><circle cx="16.500" cy="17" r="2"/><path d="M3 12h18"/>',
        'struk'      => '<path d="M5 2h14v20l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M14.500 9h-4a1.500 1.500 0 0 0 0 3h3a1.500 1.500 0 0 1 0 3H9.500M12 7v10"/>',
        'centang'    => '<path d="m5 12 5 5 9-10"/>',
        'perisai'    => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $bentuk[$nama] . '</svg>';
}

// Format tanggal Indonesia: tanggal_id('2026-12-14 09:05:00', true) => "14 Desember 2026, pukul 09.05"
function tanggal_id(?string $waktu, bool $jam = false): string
{
    if (!$waktu) {
        return '-';
    }
    $t = strtotime($waktu);
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hasil = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $jam ? $hasil . ', pukul ' . date('H.i', $t) : $hasil;
}

function rupiah(float|int|string $angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
