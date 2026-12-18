<?php
require_once __DIR__ . '/includes/sesi.php';
$penggunaAktif = pengguna();
if (($penggunaAktif['role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}
require 'data/beranda.php';

// Tahun dipilih lewat alamat: index.php?tahun=2025
$tahun = $_GET['tahun'] ?? '2026';
if (!is_string($tahun) || !isset($pendapatan[$tahun])) {
    $tahun = (string) array_key_last($pendapatan); // 2026 bisa saja tidak ada di database
}

require 'includes/header.php';
?>

<main>
    <!-- 1. HERO (SLIDE SHOW). Slide berkelas "aktif" yang terlihat -->
    <section class="hero">
        <div class="slide slide1 aktif">
            <div class="wadah">
                <div class="hero-teks">
                    <h1>Era Baru Teknologi <br>Dimulai di Sini</h1>
                    <p>Sambut era baru layanan daerah bersama Sora. Sebagai Smart One-Stop Regional Access, Sora menghubungkan berbagai sistem dalam satu aplikasi. Temukan dan akses layanan yang Anda butuhkan tanpa berpindah aplikasi.</p>
                </div>

                <div class="kolase">
                    <div class="krem k1"></div>
                    <div class="krem k2"></div>
                    <div class="krem k3"></div>
                    <img src="assets/img/pria-hijau.png" alt="Pria memegang ponsel" class="o1">
                    <img src="assets/img/wanita.png" alt="Wanita melihat ponsel" class="o2">
                    <img src="assets/img/pria-laptop.png" alt="Pria membawa laptop" class="o3">
                </div>
            </div>
        </div>

        <div class="slide slide2">
            <div class="wadah">
                <div class="hero-teks">
                    <h2>Urus Administrasi <br>Jadi Lebih Mudah</h2>
                    <p>Sora menyatukan layanan administrasi daerah dalam satu aplikasi. Akses layanan yang Anda butuhkan secara digital, tanpa perlu berpindah aplikasi.</p>
                </div>
            </div>
        </div>

        <div class="slide slide3">
            <div class="wadah">
                <div class="hero-teks">
                    <h2>Satu Tautan untuk <br>Layanan Daerah</h2>
                    <p>Sora menghubungkan berbagai sistem layanan pemerintah daerah. Temukan dan akses layanan yang Anda butuhkan lewat satu tautan, tanpa perlu berpindah aplikasi.</p>
                </div>
            </div>
        </div>

        <div class="titik">
            <button type="button" class="aktif" aria-label="Slide 1"></button>
            <button type="button" aria-label="Slide 2"></button>
            <button type="button" aria-label="Slide 3"></button>
        </div>
    </section>

    <div class="isi">
        <!-- Lingkaran hiasan di latar belakang -->
        <svg class="latar" viewBox="0 598 1440 2101" preserveAspectRatio="xMidYMin slice" aria-hidden="true">
            <defs>
                <linearGradient id="biru" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#eef7ff"/>
                    <stop offset="1" stop-color="#bfe0ff"/>
                </linearGradient>
            </defs>
            <g class="abu">
                <circle cx="1078" cy="441"  r="415.5" stroke-width="191"/>
                <circle cx="1534" cy="582"  r="411.5" stroke-width="203"/>
                <circle cx="340"  cy="1994" r="415.5" stroke-width="187"/>
                <circle cx="-117" cy="1855" r="415.5" stroke-width="191"/>
            </g>
            <circle cx="1188" cy="2798" r="414.5" stroke-width="155" fill="none" stroke="url(#biru)"/>
        </svg>

        <!-- 2. FASILITAS -->
        <section class="fasilitas">
            <div class="wadah">
                <h2 class="judul">Fasilitas</h2>

                <div class="kartu-baris">
                    <?php foreach ($fasilitas as [$gambar, $judul, $baris1, $baris2]): ?>
                        <article class="kartu">
                            <?= ikon($gambar) ?>
                            <div class="kartu-teks">
                                <h3><?= e($judul) ?></h3>
                                <p><?= e($baris1) ?> <?= e($baris2) ?></p>
                                    <?php
                                        $tujuanFasilitas = match ($judul) {
                                            'Tagihan Terpadu' => 'tagihan.php',
                                            'Pemberkasan'     => 'pemberkasan.php',
                                            'Pelaporan'       => 'laporan.php',
                                            default           => 'segera.php',
                                        };
                                    ?>
                                    <a href="<?= e($tujuanFasilitas) ?>" class="tombol">Masuk</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 3. TENTANG -->
        <section class="tentang" id="tentang">
            <div class="wadah">
                <h2>About us</h2>

                <div class="tentang-baris">
                    <img src="assets/img/tentang.jpg" alt="Petugas mendampingi warga di depan laptop">
                    <div class="tentang-teks">
                        <h3>One stop regional access</h3>
                        <p>Sora adalah aplikasi layanan digital satu pintu yang memudahkan masyarakat mengurus administrasi daerah. Dengan simulasi basis data pemerintah, Sora membantu pengguna mengurus Pajak Bumi dan Bangunan (PBB) serta membuat dokumen administrasi yang dibutuhkan dalam satu aplikasi.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. APBD -->
        <section class="apbd" id="apbd">
            <div class="wadah">
                <div class="apbd-kepala">
                    <h2>Realisasi APBD Kabupaten xyz</h2>
                    <div class="tahun">
                        <?php foreach (array_keys($pendapatan) as $t): ?>
                            <a href="?tahun=<?= $t ?>#apbd" <?= (string) $t === $tahun ? 'class="aktif" aria-current="true"' : '' ?>><?= $t ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grafik-baris">
                    <!-- Batang tegak. Skala: 3000 miliar = 160px -->
                    <div class="grafik-kiri">
                        <h3>Target Vs Realisasi Pendapatan</h3>
                        <small>Dalam Miliar Rupiah</small>

                        <div class="kanvas">
                            <div class="kisi">
                                <?php foreach (['3k', '2k', '1k', '0'] as $angka): ?>
                                    <span class="garis"><b><?= $angka ?></b></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="batang-baris">
                                <?php foreach ($pendapatan[$tahun] as [$target, $realisasi]): ?>
                                    <div class="batang" style="height:<?= round($target * 160 / 3000) ?>px"
                                         title="Target <?= $target ?> M, realisasi <?= $realisasi ?> M">
                                        <div style="height:<?= round($realisasi * 160 / 3000) ?>px"></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="sumbu">
                            <?php foreach ($labelSumbu as $label): ?>
                                <span><?= e($label) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Batang mendatar. Lebar dalam persen (520 miliar = penuh), agar tetap benar di layar kecil -->
                    <div class="grafik-kanan">
                        <div class="kanan-kepala">
                            <h3>Belanja per Urusan</h3>
                        </div>
                        <small><i class="bendera"></i> Kabupaten xyz</small>

                        <div class="rel-daftar">
                            <?php foreach (($belanja[$tahun] ?? []) as $i => [$pagu, $realisasi]):
                                $lebarPagu = $pagu > 0 ? round($pagu / 520 * 100, 2) : 0;
                                $lebarRealisasi = $pagu > 0 ? round($realisasi / $pagu * 100, 2) : 0;
                            ?>
                                <div class="rel" style="width:<?= $lebarPagu ?>%"
                                     title="<?= e($namaUrusan[$i]) ?>: <?= $realisasi ?> dari <?= $pagu ?> M">
                                    <div style="width:<?= $lebarRealisasi ?>%">
                                        <span><?= e($namaUrusan[$i]) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. TANYA JAWAB -->
        <section class="faq" id="faq">
            <div class="wadah">
                <h2 class="judul">Pertanyaan Umum</h2>

                <div class="tab-tombol">
                    <?php foreach (array_keys($faq) as $i => $nama): ?>
                        <button type="button" data-tab="tab<?= $i ?>" class="<?= $i === 0 ? 'aktif' : '' ?>"><?= e($nama) ?></button>
                    <?php endforeach; ?>
                </div>

                <?php foreach (array_values($faq) as $i => $daftar): ?>
                    <div class="tab-isi" id="tab<?= $i ?>" <?= $i === 0 ? '' : 'hidden' ?>>
                        <?php foreach ($daftar as $j => [$gambar, $tanya, $jawab]): ?>
                            <details name="faq<?= $i ?>" <?= $j === 0 ? 'open' : '' ?>>
                                <summary><?= ikon($gambar) ?> <?= e($tanya) ?></summary>
                                <p><?= e($jawab) ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php require 'includes/footer.php'; ?>