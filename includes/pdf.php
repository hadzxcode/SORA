<?php
// Generator PDF ringan untuk bukti bayar SORA.
// Menanam font Plus Jakarta Sans (TrueType) langsung di dalam PDF supaya
// tampilannya mengikuti halaman "Cetak halaman" (bukti.php) di browser.
// Koordinat tata letak memakai satuan CSS px (A4 96 dpi), lalu dikonversi ke pt PDF.

final class PdfDokumen
{
    public const LEBAR_CSS = 793.7;
    public const TINGGI_CSS = 1122.52;
    private const SKALA = 0.75; // 1 CSS px = 0,75 pt

    /** @var string[] isi stream tiap halaman */
    private array $halaman = [];

    /** @var array<string, array> cache font yang sudah dibaca */
    private array $font = [];

    /** @var array<int, array> gambar yang disisipkan ke halaman */
    private array $gambar = [];

    /** @var array<string, array{berkas:string, nama:string, res:string}> */
    private array $definisiFont;

    public function __construct(?array $berkasFont = null)
    {
        $akar = dirname(__DIR__);
        $bawaan = [
            'regular'   => ['berkas' => $akar . '/assets/fonts/pdf/jakarta-400.ttf', 'nama' => 'PlusJakartaSans-Regular',  'res' => 'FR'],
            'medium'    => ['berkas' => $akar . '/assets/fonts/pdf/jakarta-500.ttf', 'nama' => 'PlusJakartaSans-Medium',   'res' => 'FM'],
            'semibold'  => ['berkas' => $akar . '/assets/fonts/pdf/jakarta-600.ttf', 'nama' => 'PlusJakartaSans-SemiBold', 'res' => 'FS'],
            'bold'      => ['berkas' => $akar . '/assets/fonts/pdf/jakarta-700.ttf', 'nama' => 'PlusJakartaSans-Bold',     'res' => 'FB'],
            'helvetica' => ['berkas' => '',                                         'nama' => 'Helvetica',                'res' => 'HV'],
        ];
        if (is_array($berkasFont)) {
            foreach ($berkasFont as $alias => $berkas) {
                if (isset($bawaan[$alias]) && $alias !== 'helvetica') {
                    $bawaan[$alias]['berkas'] = $berkas;
                }
            }
        }
        $this->definisiFont = $bawaan;
    }

    // ---------------------------------------------------------------------
    // Utilitas angka & warna
    // ---------------------------------------------------------------------

    public static function angka(float $n): string
    {
        $s = number_format($n, 3, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');
        return $s === '' || $s === '-0' ? '0' : $s;
    }

    /** Warna dari "#rrggbb" menjadi [r,g,b] 0..1 */
    public static function warna(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    private static function opWarna(array $rgb, bool $garis = false): string
    {
        return self::angka($rgb[0]) . ' ' . self::angka($rgb[1]) . ' ' . self::angka($rgb[2]) . ($garis ? " RG\n" : " rg\n");
    }

    /** Konversi koordinat CSS px (kiri-atas) ke pt PDF (kiri-bawah). */
    private static function pt(float $x, float $y): array
    {
        return [$x * self::SKALA, (self::TINGGI_CSS - $y) * self::SKALA];
    }

    private static function hex4(int $gid): string
    {
        return sprintf('%04X', $gid & 0xFFFF);
    }

    private static function kodepoin(string $teks): array
    {
        $hasil = [];
        $panjang = strlen($teks);
        for ($i = 0; $i < $panjang;) {
            $c = ord($teks[$i]);
            if ($c < 0x80) {
                $hasil[] = $c;
                $i++;
            } elseif (($c & 0xE0) === 0xC0 && $i + 1 < $panjang) {
                $hasil[] = (($c & 0x1F) << 6) | (ord($teks[$i + 1]) & 0x3F);
                $i += 2;
            } elseif (($c & 0xF0) === 0xE0 && $i + 2 < $panjang) {
                $hasil[] = (($c & 0x0F) << 12) | ((ord($teks[$i + 1]) & 0x3F) << 6) | (ord($teks[$i + 2]) & 0x3F);
                $i += 3;
            } elseif (($c & 0xF8) === 0xF0 && $i + 3 < $panjang) {
                $hasil[] = (($c & 0x07) << 18) | ((ord($teks[$i + 1]) & 0x3F) << 12) | ((ord($teks[$i + 2]) & 0x3F) << 6) | (ord($teks[$i + 3]) & 0x3F);
                $i += 4;
            } else {
                $hasil[] = 0x3F;
                $i++;
            }
        }
        return $hasil;
    }

    private static function teksPdf(string $teks): string
    {
        $teks = str_replace(
            ['·', '–', '—', '…', '‘', '’', '“', '”', "\u{00A0}"],
            ['-', '-', '-', '...', "'", "'", '"', '"', ' '],
            $teks
        );
        if (function_exists('iconv')) {
            $ubah = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $teks);
            if ($ubah !== false) {
                $teks = $ubah;
            }
        }
        $teks = preg_replace('/[^\x20-\x7E]/', '', $teks) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $teks);
    }

    // ---------------------------------------------------------------------
    // Pembaca TTF (cmap, hmtx, head, hhea, maxp, OS/2)
    // ---------------------------------------------------------------------

    private static function u16(string $d, int $o): int
    {
        return unpack('n', substr($d, $o, 2))[1];
    }

    private static function s16(string $d, int $o): int
    {
        $v = self::u16($d, $o);
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    private static function u32(string $d, int $o): int
    {
        return unpack('N', substr($d, $o, 4))[1];
    }

    private function bacaFont(string $alias): array
    {
        $def = $this->definisiFont[$alias];
        if ($alias === 'helvetica') {
            return ['alias' => 'helvetica', 'res' => $def['res'], 'nama' => $def['nama']];
        }
        $berkas = $def['berkas'];
        if (!is_file($berkas)) {
            throw new RuntimeException('Berkas font PDF tidak ditemukan: ' . $berkas);
        }
        $data = (string) file_get_contents($berkas);
        $jumlahTabel = self::u16($data, 4);
        $tabel = [];
        for ($i = 0; $i < $jumlahTabel; $i++) {
            $o = 12 + $i * 16;
            $tabel[substr($data, $o, 4)] = [
                'offset'  => self::u32($data, $o + 8),
                'panjang' => self::u32($data, $o + 12),
            ];
        }
        $head = $tabel['head']['offset'];
        $hhea = $tabel['hhea']['offset'];
        $maxp = $tabel['maxp']['offset'];
        $hmtx = $tabel['hmtx']['offset'];

        $upem = max(1, self::u16($data, $head + 18));
        $jumlahGlyph = self::u16($data, $maxp + 4);
        $jumlahMetrik = self::u16($data, $hhea + 34);
        $naik = self::s16($data, $hhea + 4) / $upem;
        $turun = -self::s16($data, $hhea + 6) / $upem;
        $bbox = [
            self::s16($data, $head + 36),
            self::s16($data, $head + 38),
            self::s16($data, $head + 40),
            self::s16($data, $head + 42),
        ];
        $cap = 0;
        if (isset($tabel['OS/2']) && $tabel['OS/2']['panjang'] >= 90) {
            $cap = self::s16($data, $tabel['OS/2']['offset'] + 88);
        }
        if ($cap <= 0) {
            $cap = (int) round($naik * $upem * 0.72);
        }

        $lebar = [];
        $lebarTerakhir = 0;
        for ($gid = 0; $gid < $jumlahGlyph; $gid++) {
            if ($gid < $jumlahMetrik) {
                $lebarTerakhir = self::u16($data, $hmtx + $gid * 4);
            }
            $lebar[$gid] = (int) round($lebarTerakhir * 1000 / $upem);
        }

        $peta = $this->bacaCmap($data, $tabel['cmap']['offset']);
        $skala = 1000 / $upem;
        $bbox = array_map(static fn(int $v): int => (int) round($v * $skala), $bbox);

        return [
            'alias'  => $alias,
            'res'    => $def['res'],
            'nama'   => $def['nama'],
            'ttf'    => $data,
            'lebar'  => $lebar,
            'peta'   => $peta,
            'naik'   => $naik,
            'turun'  => $turun,
            'cap'    => $cap / $upem,
            'naik1000' => (int) round($naik * 1000),
            'turun1000' => (int) round($turun * 1000),
            'cap1000' => (int) round($cap * 1000 / $upem),
            'bbox'   => $bbox,
        ];
    }

    private function bacaCmap(string $data, int $cmap): array
    {
        $jumlah = self::u16($data, $cmap + 2);
        $pilih = null;
        for ($i = 0; $i < $jumlah; $i++) {
            $o = $cmap + 4 + $i * 8;
            $pid = self::u16($data, $o);
            $eid = self::u16($data, $o + 2);
            $sub = $cmap + self::u32($data, $o + 4);
            $fmt = self::u16($data, $sub);
            $layak = false;
            if ($fmt === 12 && (($pid === 3 && $eid === 10) || $pid === 0)) {
                $layak = true;
            } elseif ($fmt === 4 && (($pid === 3 && $eid === 1) || $pid === 0)) {
                $layak = ($pilih === null) || ($pilih['fmt'] !== 12);
            }
            if ($layak && ($pilih === null || ($pilih['fmt'] !== 12 && $fmt === 12))) {
                $pilih = ['fmt' => $fmt, 'sub' => $sub];
            }
        }
        $peta = [];
        if ($pilih === null) {
            return $peta;
        }
        $sub = $pilih['sub'];
        if ($pilih['fmt'] === 12) {
            $kelompok = self::u32($data, $sub + 12);
            for ($g = 0; $g < $kelompok; $g++) {
                $o = $sub + 16 + $g * 12;
                $awal = self::u32($data, $o);
                $akhir = self::u32($data, $o + 4);
                $gidAwal = self::u32($data, $o + 8);
                if ($akhir - $awal > 2000) {
                    $akhir = $awal + 2000;
                }
                for ($cp = $awal; $cp <= $akhir; $cp++) {
                    $gid = $gidAwal + ($cp - $awal);
                    if ($gid !== 0) {
                        $peta[$cp] = $gid;
                    }
                }
            }
            return $peta;
        }
        $segX2 = self::u16($data, $sub + 6);
        $seg = intdiv($segX2, 2);
        $ujung = $sub + 14;
        $awal = $ujung + $segX2 + 2;
        $delta = $awal + $segX2;
        $range = $delta + $segX2;
        for ($s = 0; $s < $seg; $s++) {
            $akhir = self::u16($data, $ujung + $s * 2);
            $mulai = self::u16($data, $awal + $s * 2);
            $d = self::s16($data, $delta + $s * 2);
            $ro = self::u16($data, $range + $s * 2);
            if ($mulai > $akhir) {
                continue;
            }
            for ($cp = $mulai; $cp <= $akhir; $cp++) {
                if ($cp === 0xFFFF) {
                    break;
                }
                if ($ro === 0) {
                    $gid = ($cp + $d) & 0xFFFF;
                } else {
                    $pos = $range + $s * 2 + $ro + ($cp - $mulai) * 2;
                    if ($pos + 1 >= strlen($data)) {
                        continue;
                    }
                    $gid = self::u16($data, $pos);
                    if ($gid !== 0) {
                        $gid = ($gid + $d) & 0xFFFF;
                    }
                }
                if ($gid !== 0) {
                    $peta[$cp] = $gid;
                }
            }
        }
        return $peta;
    }

    private function font(string $alias): array
    {
        if (!isset($this->font[$alias])) {
            $this->font[$alias] = $this->bacaFont($alias);
        }
        return $this->font[$alias];
    }

    public function metrik(string $alias): array
    {
        $f = $this->font($alias);
        if ($alias === 'helvetica') {
            return ['naik' => 0.718, 'turun' => 0.207, 'cap' => 0.718];
        }
        return ['naik' => $f['naik'], 'turun' => $f['turun'], 'cap' => $f['cap']];
    }

    private function gid(array $f, int $cp): int
    {
        if (isset($f['peta'][$cp])) {
            return $f['peta'][$cp];
        }
        $ganti = [
            0x2013 => 0x2D, 0x2014 => 0x2D, 0x2212 => 0x2D,
            0x2018 => 0x27, 0x2019 => 0x27, 0x201C => 0x22, 0x201D => 0x22,
            0x2026 => 0x2E, 0x00A0 => 0x20, 0x2009 => 0x20, 0x202F => 0x20,
            0x2022 => 0x2D, 0x00B7 => 0x2D,
        ];
        if (isset($ganti[$cp], $f['peta'][$ganti[$cp]])) {
            return $f['peta'][$ganti[$cp]];
        }
        return $f['peta'][0x3F] ?? 0;
    }

    // ---------------------------------------------------------------------
    // Ukur & bungkus teks (satuan CSS px)
    // ---------------------------------------------------------------------

    public function lebar(string $teks, string $alias, float $ukuran): float
    {
        $f = $this->font($alias);
        if ($alias === 'helvetica') {
            return strlen(self::teksPdf($teks)) * $ukuran * 0.5;
        }
        $total = 0;
        foreach (self::kodepoin($teks) as $cp) {
            $gid = $this->gid($f, $cp);
            $total += $f['lebar'][$gid] ?? 500;
        }
        return $total / 1000 * $ukuran;
    }

    public function bungkus(string $teks, string $alias, float $ukuran, float $lebarMaks): array
    {
        $teks = trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
        if ($teks === '') {
            return [''];
        }
        $kata = explode(' ', $teks);
        $baris = [];
        $kini = '';
        foreach ($kata as $k) {
            $calon = $kini === '' ? $k : $kini . ' ' . $k;
            if ($kini !== '' && $this->lebar($calon, $alias, $ukuran) > $lebarMaks) {
                $baris[] = $kini;
                $kini = $k;
            } else {
                $kini = $calon;
            }
        }
        if ($kini !== '') {
            $baris[] = $kini;
        }
        return $baris;
    }

    // ---------------------------------------------------------------------
    // Halaman & operator gambar
    // ---------------------------------------------------------------------

    public function halamanBaru(): int
    {
        $this->halaman[] = '';
        return count($this->halaman) - 1;
    }

    public function jumlahHalaman(): int
    {
        return count($this->halaman);
    }

    private function tambah(string $operator): void
    {
        if (!$this->halaman) {
            $this->halamanBaru();
        }
        $this->halaman[count($this->halaman) - 1] .= $operator;
    }

    /** Tulis teks dengan koordinat CSS px; $yDasar = garis dasar (baseline) dari atas. */
    public function teks(float $x, float $yDasar, string $teks, string $alias, float $ukuran, array $warna, string $rata = 'kiri'): void
    {
        if ($teks === '' || $ukuran <= 0) {
            return;
        }
        $f = $this->font($alias);
        $lebar = $this->lebar($teks, $alias, $ukuran);
        if ($rata === 'kanan') {
            $x -= $lebar;
        } elseif ($rata === 'tengah') {
            $x -= $lebar / 2;
        }
        [$xp, $yp] = self::pt($x, $yDasar);
        $op = self::opWarna($warna) . 'BT /' . $f['res'] . ' ' . self::angka($ukuran * self::SKALA) . ' Tf ';
        if ($alias === 'helvetica') {
            $op .= '1 0 0 1 ' . self::angka($xp) . ' ' . self::angka($yp) . ' Tm (' . self::teksPdf($teks) . ") Tj ET\n";
        } else {
            $hex = '';
            foreach (self::kodepoin($teks) as $cp) {
                $hex .= self::hex4($this->gid($f, $cp));
            }
            $op .= '1 0 0 1 ' . self::angka($xp) . ' ' . self::angka($yp) . ' Tm <' . $hex . "> Tj ET\n";
        }
        $this->tambah($op);
    }

    /** Teks multi-baris; mengembalikan baris terakhir (y baseline). */
    public function teksBaris(float $x, float $yBarisAtas, float $tinggiBaris, array $baris, string $alias, float $ukuran, array $warna, string $rata = 'kiri'): float
    {
        $m = $this->metrik($alias);
        $setengah = ($tinggiBaris - ($m['naik'] + $m['turun']) * $ukuran) / 2;
        $y = $yBarisAtas + $setengah + $m['naik'] * $ukuran;
        foreach ($baris as $teks) {
            $this->teks($x, $y, $teks, $alias, $ukuran, $warna, $rata);
            $y += $tinggiBaris;
        }
        return $y;
    }

    /** Baseline huruf pertama dalam kotak baris setinggi $tinggiBaris px. */
    public function dasarBaris(float $yBarisAtas, float $tinggiBaris, float $ukuran, string $alias): float
    {
        $m = $this->metrik($alias);
        return $yBarisAtas + ($tinggiBaris - ($m['naik'] + $m['turun']) * $ukuran) / 2 + $m['naik'] * $ukuran;
    }

    public function kotak(float $x, float $y, float $lebar, float $tinggi, float $radius, ?array $isi = null, ?array $garis = null, float $tebal = 1.0): void
    {
        [$kiri, $atas] = self::pt($x, $y);
        [$kanan, $bawah] = self::pt($x + $lebar, $y + $tinggi);
        $r = max(0, min($radius * self::SKALA, ($kanan - $kiri) / 2, ($atas - $bawah) / 2));
        if ($r <= 0.001) {
            $jalur = self::angka($kiri) . ' ' . self::angka($bawah) . ' ' . self::angka($kanan - $kiri) . ' ' . self::angka($atas - $bawah) . " re\n";
        } else {
            $k = 0.5522847498 * $r;
            $jalur = self::angka($kiri + $r) . ' ' . self::angka($bawah) . " m\n"
                . self::angka($kanan - $r) . ' ' . self::angka($bawah) . " l\n"
                . self::angka($kanan - $r + $k) . ' ' . self::angka($bawah) . ' ' . self::angka($kanan) . ' ' . self::angka($bawah + $r - $k) . ' ' . self::angka($kanan) . ' ' . self::angka($bawah + $r) . " c\n"
                . self::angka($kanan) . ' ' . self::angka($atas - $r) . " l\n"
                . self::angka($kanan) . ' ' . self::angka($atas - $r + $k) . ' ' . self::angka($kanan - $r + $k) . ' ' . self::angka($atas) . ' ' . self::angka($kanan - $r) . ' ' . self::angka($atas) . " c\n"
                . self::angka($kiri + $r) . ' ' . self::angka($atas) . " l\n"
                . self::angka($kiri + $r - $k) . ' ' . self::angka($atas) . ' ' . self::angka($kiri) . ' ' . self::angka($atas - $r + $k) . ' ' . self::angka($kiri) . ' ' . self::angka($atas - $r) . " c\n"
                . self::angka($kiri) . ' ' . self::angka($bawah + $r) . " l\n"
                . self::angka($kiri) . ' ' . self::angka($bawah + $r - $k) . ' ' . self::angka($kiri + $r - $k) . ' ' . self::angka($bawah) . ' ' . self::angka($kiri + $r) . ' ' . self::angka($bawah) . " c\nh\n";
        }
        $op = '';
        if ($isi !== null) {
            $op .= self::opWarna($isi);
        }
        if ($garis !== null) {
            $op .= self::opWarna($garis, true) . self::angka($tebal * self::SKALA) . " w\n";
        }
        $op .= $jalur;
        if ($isi !== null && $garis !== null) {
            $op .= "B\n";
        } elseif ($isi !== null) {
            $op .= "f\n";
        } else {
            $op .= "S\n";
        }
        $this->tambah($op);
    }

    public function garis(float $x1, float $y1, float $x2, float $y2, array $warna, float $tebal = 1.0): void
    {
        [$a1, $b1] = self::pt($x1, $y1);
        [$a2, $b2] = self::pt($x2, $y2);
        $this->tambah(self::opWarna($warna, true) . self::angka($tebal * self::SKALA) . " w 0 J\n"
            . self::angka($a1) . ' ' . self::angka($b1) . " m\n"
            . self::angka($a2) . ' ' . self::angka($b2) . " l\nS\n");
    }

    /** Sisipkan gambar PNG/JPEG. $yAtas = sisi atas gambar dalam CSS px. */
    public function gambar(string $file, float $x, float $yAtas, float $lebar, float $tinggi): void
    {
        if (!is_file($file)) {
            return;
        }
        $info = @getimagesize($file);
        if (!$info || empty($info['mime'])) {
            return;
        }
        $sumber = $info['mime'] === 'image/png' ? @imagecreatefrompng($file)
            : ($info['mime'] === 'image/jpeg' ? @imagecreatefromjpeg($file) : null);
        if (!$sumber) {
            return;
        }

        $px = imagesx($sumber);
        $py = imagesy($sumber);
        $kanvas = imagecreatetruecolor($px, $py);
        $putih = imagecolorallocate($kanvas, 255, 255, 255);
        imagefill($kanvas, 0, 0, $putih);
        imagecopy($kanvas, $sumber, 0, 0, 0, 0, $px, $py);

        $mentah = '';
        for ($baris = 0; $baris < $py; $baris++) {
            for ($kolom = 0; $kolom < $px; $kolom++) {
                $warna = imagecolorat($kanvas, $kolom, $baris);
                $mentah .= chr(($warna >> 16) & 0xFF) . chr(($warna >> 8) & 0xFF) . chr($warna & 0xFF);
            }
        }
        imagedestroy($sumber);
        imagedestroy($kanvas);

        $res = 'Im' . (count($this->gambar) + 1);
        $this->gambar[] = [
            'res'    => $res,
            'lebar'  => $px,
            'tinggi' => $py,
            'data'   => (string) gzcompress($mentah, 9),
        ];

        [$xp, $yp] = self::pt($x, $yAtas + $tinggi);
        $this->tambah('q ' . self::angka($lebar * self::SKALA) . ' 0 0 '
            . self::angka($tinggi * self::SKALA) . ' ' . self::angka($xp) . ' ' . self::angka($yp)
            . ' cm /' . $res . " Do Q\n");
    }

    /** Ikon peringatan (segitiga dengan seru), kotak 24x24 diskalakan ke $ukuran CSS px. */
    public function ikonPeringatan(float $x, float $y, float $ukuran, array $warna, float $tebalUnit = 2.0): void
    {
        $s = $ukuran / 24;
        $p = static function (float $ux, float $uy) use ($x, $y, $s): array {
            return self::pt($x + $ux * $s, $y + $uy * $s);
        };
        $g = self::angka($tebalUnit * $s * self::SKALA);
        $op = self::opWarna($warna, true) . $g . " w 1 j 1 J\n";
        [$a, $b] = $p(12, 3.6);
        [$c, $d] = $p(2.2, 19.2);
        [$e, $f] = $p(21.8, 19.2);
        $op .= self::angka($a) . ' ' . self::angka($b) . ' m ' . self::angka($c) . ' ' . self::angka($d) . ' l ' . self::angka($e) . ' ' . self::angka($f) . " l h S\n";
        [$a, $b] = $p(12, 9.5);
        [$c, $d] = $p(12, 14);
        $op .= self::angka($a) . ' ' . self::angka($b) . ' m ' . self::angka($c) . ' ' . self::angka($d) . " l S\n";
        [$a, $b] = $p(12, 17.2);
        [$c, $d] = $p(12.05, 17.2);
        $op .= $g . ' w ' . self::angka($a) . ' ' . self::angka($b) . ' m ' . self::angka($c) . ' ' . self::angka($d) . " l S\n";
        $this->tambah($op);
    }

    /** Ikon struk (kuitansi) Lucide, kotak 24x24 diskalakan ke $ukuran CSS px. */
    public function ikonStruk(float $x, float $y, float $ukuran, array $warna, float $tebalUnit = 2.0): void
    {
        $s = $ukuran / 24;
        $p = static function (float $ux, float $uy) use ($x, $y, $s): array {
            return self::pt($x + $ux * $s, $y + $uy * $s);
        };
        $g = self::angka($tebalUnit * $s * self::SKALA);
        $op = self::opWarna($warna, true) . $g . " w 1 j 1 J\n";
        $titik = [[5, 2], [19, 2], [19, 22], [16, 20], [14, 22], [12, 20], [10, 22], [8, 20], [5, 22]];
        foreach ($titik as $i => [$ux, $uy]) {
            [$a, $b] = $p($ux, $uy);
            $op .= self::angka($a) . ' ' . self::angka($b) . ($i === 0 ? " m\n" : " l\n");
        }
        $op .= "h S\n";
        // Lengkung dolar di dalam struk.
        $q = static function (float $ux, float $uy) use ($p): string {
            [$a, $b] = $p($ux, $uy);
            return self::angka($a) . ' ' . self::angka($b);
        };
        $op .= $q(14.5, 9) . ' m ' . $q(10.5, 9) . " l\n"
            . $q(9.67, 9) . ' ' . $q(9, 9.67) . ' ' . $q(9, 10.5) . " c\n"
            . $q(9, 11.33) . ' ' . $q(9.67, 12) . ' ' . $q(10.5, 12) . " c\n"
            . $q(13.5, 12) . " l\n"
            . $q(14.33, 12) . ' ' . $q(15, 12.67) . ' ' . $q(15, 13.5) . " c\n"
            . $q(15, 14.33) . ' ' . $q(14.33, 15) . ' ' . $q(13.5, 15) . " c\n"
            . $q(9.5, 15) . " l S\n";
        $op .= $q(12, 7) . ' m ' . $q(12, 17) . " l S\n";
        $this->tambah($op);
    }

    // ---------------------------------------------------------------------
    // Perakitan berkas PDF
    // ---------------------------------------------------------------------

    private function toUnicode(array $f): string
    {
        $peta = [];
        foreach ($f['peta'] as $cp => $gid) {
            if (!isset($peta[$gid]) && $cp <= 0xFFFF) {
                $peta[$gid] = $cp;
            }
        }
        ksort($peta);
        $teks = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
            . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
            . "/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n"
            . "1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
        foreach (array_chunk($peta, 100, true) as $potong) {
            $teks .= count($potong) . " beginbfchar\n";
            foreach ($potong as $gid => $cp) {
                $teks .= '<' . self::hex4($gid) . '> <' . sprintf('%04X', $cp) . ">\n";
            }
            $teks .= "endbfchar\n";
        }
        $teks .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend\n";
        return $teks;
    }

    private static function stream(string $isi, string $tambahan = ''): string
    {
        return '<< /Length ' . strlen($isi) . $tambahan . " >>\nstream\n" . $isi . "\nendstream";
    }

    public function buat(): string
    {
        $this->font('regular');
        $this->font('medium');
        $this->font('semibold');
        $this->font('bold');
        $this->font('helvetica');

        $objek = [];
        $berikut = 3; // 1 = Catalog, 2 = Pages
        $fontRes = [];

        foreach (['regular', 'medium', 'semibold', 'bold'] as $alias) {
            $f = $this->font[$alias];
            $idType0 = $berikut++;
            $idCid = $berikut++;
            $idDesc = $berikut++;
            $idFile = $berikut++;
            $idToUni = $berikut++;
            $fontRes[$f['res']] = $idType0;

            $lebarString = '';
            foreach ($f['lebar'] as $w) {
                $lebarString .= $w . ' ';
            }
            $lebarString = trim($lebarString);
            $bbox = implode(' ', $f['bbox']);
            $nama = $f['nama'];

            $objek[$idType0] = '<< /Type /Font /Subtype /Type0 /BaseFont /' . $nama . ' /Encoding /Identity-H '
                . '/DescendantFonts [' . $idCid . ' 0 R] /ToUnicode ' . $idToUni . ' 0 R >>';
            $objek[$idCid] = '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $nama . ' '
                . '/CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> '
                . '/FontDescriptor ' . $idDesc . ' 0 R /DW 1000 /W [0 [' . $lebarString . ']] /CIDToGIDMap /Identity >>';
            $objek[$idDesc] = '<< /Type /FontDescriptor /FontName /' . $nama . ' /Flags 4 /FontBBox [' . $bbox . '] '
                . '/ItalicAngle 0 /Ascent ' . $f['naik1000'] . ' /Descent -' . $f['turun1000'] . ' /CapHeight ' . $f['cap1000']
                . ' /StemV 80 /FontFile2 ' . $idFile . ' 0 R >>';
            $terkompresi = gzcompress($f['ttf'], 9);
            $objek[$idFile] = self::stream((string) $terkompresi, ' /Length1 ' . strlen($f['ttf']) . ' /Filter /FlateDecode');
            $objek[$idToUni] = self::stream($this->toUnicode($f));
        }

        $idHelvetica = $berikut++;
        $fontRes['HV'] = $idHelvetica;
        $objek[$idHelvetica] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        $gambarRes = [];
        foreach ($this->gambar as $g) {
            $idGambar = $berikut++;
            $gambarRes[$g['res']] = $idGambar;
            $objek[$idGambar] = self::stream($g['data'],
                ' /Type /XObject /Subtype /Image /Width ' . $g['lebar'] . ' /Height ' . $g['tinggi']
                . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode');
        }

        $halamanIds = [];
        foreach ($this->halaman as $isi) {
            $idKonten = $berikut++;
            $idHalaman = $berikut++;
            $halamanIds[] = $idHalaman;
            $objek[$idKonten] = self::stream($isi);
            $fontMap = '';
            foreach ($fontRes as $res => $id) {
                $fontMap .= '/' . $res . ' ' . $id . ' 0 R ';
            }
            $xObjectMap = '';
            foreach ($gambarRes as $res => $id) {
                $xObjectMap .= '/' . $res . ' ' . $id . ' 0 R ';
            }
            $objek[$idHalaman] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] '
                . '/Resources << /ProcSet [/PDF /Text /ImageB /ImageC] /Font << ' . trim($fontMap) . ' >> '
                . ($xObjectMap !== '' ? '/XObject << ' . trim($xObjectMap) . ' >> ' : '')
                . '>> /Contents ' . $idKonten . ' 0 R >>';
        }
        $objek[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objek[2] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn(int $id): string => $id . ' 0 R', $halamanIds))
            . '] /Count ' . count($halamanIds) . ' >>';
        ksort($objek);

        $pdf = "%PDF-1.7\n%\xE2\xE3\xCF\xD3\n";
        $offset = [];
        foreach ($objek as $nomor => $isi) {
            $offset[$nomor] = strlen($pdf);
            $pdf .= $nomor . " 0 obj\n" . $isi . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $jumlah = max(array_keys($objek)) + 1;
        $pdf .= "xref\n0 " . $jumlah . "\n0000000000 65535 f \n";
        for ($i = 1; $i < $jumlah; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offset[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . $jumlah . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $pdf;
    }
}
