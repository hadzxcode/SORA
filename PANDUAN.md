# Panduan SORA, Tahap 1: Beranda

## A. Menjalankan dengan XAMPP
1. Salin folder `sora` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, klik Start pada Apache.
3. Buka browser ke http://localhost/sora/

MySQL belum diperlukan selama tahap frontend. Database `db_sora` dipakai nanti.
Jangan membuka `index.php` dengan klik dua kali.

## B. Struktur folder
    sora/
      index.php            halaman beranda (kerangka)
      segera.php           halaman sementara untuk menu yang belum jadi
      data/beranda.php     isi teks dan angka
      includes/
        header.php         bagian atas (navbar), dipakai semua halaman
        footer.php         bagian bawah
        fungsi.php         fungsi bantuan
      assets/
        css/style.css      tampilan (warna, ukuran, posisi)
        js/main.js         interaksi klik
        img/               gambar

Folder tahap berikutnya (BELUM dibuat): `config/` (koneksi database), `database/` (tabel SQL),
`auth/` (daftar dan login), `warga/`, `admin/`.

## C. Peran tiap bahasa
- HTML: rangka rumah (judul, gambar, tombol).
- CSS: cat dan tata letak.
- JS: saklar, bereaksi saat diklik.
- PHP: pelayan di belakang, menyiapkan halaman sebelum dikirim ke browser.

## D. Tiga baris PHP yang sering muncul
- `require 'includes/header.php';` menempelkan isi file lain.
- `<?= e($f['judul']) ?>` menampilkan teks dengan aman.
- `foreach (...)` mengulang: 3 data fasilitas menghasilkan 3 kartu.

## E. Latihan (lakukan, simpan, lalu refresh browser)
1. `assets/css/style.css`, baris `:root`: ganti `--biru` menjadi `#16a34a`.
2. `data/beranda.php`: ubah teks kartu "Pelaporan".
3. `data/beranda.php`: tambah satu pertanyaan pada tab "Umum".

## F. Gambar
Semua gambar ada di `assets/img/`, font di `assets/fonts/` (bisa dipakai tanpa internet).

## G. Cara kerja tata letak beranda
Halaman digambar selebar 1440px persis seperti desain, diperkecil oleh `main.js` pada layar sempit dan dipusatkan pada layar lebar. Font: Plus Jakarta Sans.
`left` = jarak dari kiri, `top` = jarak dari atas. Untuk menggeser sesuatu, ubah dua angka itu di `style.css`.
Tampilan HP masih berupa versi kecil dari desain laptop sampai desain mobile tersedia.
