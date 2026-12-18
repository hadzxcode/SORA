<div align="center">
  <img src="assets/img/logo.png" alt="SORA Logo" width="220" />

  <h3>Smart One-Stop Regional Access</h3>
  <p>Portal layanan daerah terpadu dalam satu aplikasi — tagihan, pemberkasan, dan pelaporan warga.</p>

  <p>
    <img src="https://img.shields.io/badge/PHP-Native-777BB4?logo=php&logoColor=white" alt="PHP" />
    <img src="https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white" alt="MySQL" />
    <img src="https://img.shields.io/badge/Midtrans-Sandbox-00AEEF?logoColor=white" alt="Midtrans Sandbox" />
    <img src="https://img.shields.io/badge/Status-Prototype%20%2F%20Simulasi-F59E0B" alt="Status" />
  </p>
</div>

---

## Tentang SORA

**SORA (Smart One-Stop Regional Access)** adalah prototipe portal layanan publik daerah yang menyatukan berbagai kebutuhan administrasi warga dalam satu pintu. Melalui SORA, warga dapat mengakses layanan tagihan, mengajukan berkas administrasi, serta menyampaikan laporan/aspirasi tanpa berpindah aplikasi.

> **Catatan:** Proyek ini merupakan **simulasi/prototipe**. Seluruh data, angka APBD, transaksi, dan dokumen yang dihasilkan hanyalah contoh dan **bukan data resmi**. Jangan menggunakan NIK atau dokumen asli pada prototipe ini.

## Fitur Utama

### Untuk Warga
- **Beranda informatif** — Hero section, ringkasan fasilitas, profil layanan, visualisasi APBD (pendapatan & belanja), serta FAQ.
- **Tagihan Terpadu** — Lihat dan kelola berbagai tagihan dalam satu tempat:
  - PBB-P2
  - Pajak Kendaraan Bermotor (PKB)
  - e-Tilang
  - BPJS
  - Pajak Usaha
  - Pajak Reklame
  - UMKM
- **Pembayaran Simulasi (Midtrans Sandbox)** — Mendukung alur pembayaran melalui virtual account, QRIS, dan e-wallet. Bisa memilih beberapa tagihan sekaligus dalam satu transaksi.
- **Pemberkasan Digital** — Pengajuan berkas administrasi secara online:
  - Surat Keterangan Domisili
  - SKTM (Surat Keterangan Tidak Mampu)
  - Surat Pengantar Pernikahan
  - Surat Pengantar Kematian
  - Pemberkasan UMKM
- **Pelaporan & Aspirasi** — Kirim pengaduan/aspirasi dan pantau statusnya dengan nomor tiket (contoh: `SORA-LAP-0001`).
- **Riwayat & Bukti** — Riwayat transaksi/pengajuan dan unduh bukti pembayaran digital (PDF, berlabel simulasi).
- **Notifikasi** — Pembaruan status layanan untuk pengguna.
- **Akun Pengguna** — Daftar, masuk, reset, pengaturan akun, dan sesi pengguna.

### Untuk Admin
- **Dashboard Admin** — Pengelolaan data layanan dan pemantauan aktivitas.
- **Pengelolaan APBD** — Data APBD pada beranda dapat dikelola melalui dashboard.
- **Verifikasi & Tindak Lanjut** — Memproses pengajuan berkas/laporan (verifikasi, setujui/tolak, minta revisi).

## Alur Status

| Layanan | Alur Status |
|---|---|
| **Laporan** | Diterima → Diverifikasi → Diproses → Selesai / Ditolak |
| **Pemberkasan** | Diajukan → Diverifikasi → Disetujui / Ditolak / Revisi |
| **Pembayaran** | Belum bayar → Menunggu pembayaran → Berhasil / Gagal / Kedaluwarsa |

## Tech Stack

- **Backend:** PHP (native, tanpa framework)
- **Database:** MySQL / MariaDB (PDO)
- **Frontend:** HTML, CSS, JavaScript (vanilla)
- **Payment Gateway:** Midtrans Snap API (Sandbox)
- **Web Server:** Apache (XAMPP)
- **PDF:** Generator bukti/dokumen PDF berbasis PHP

## Struktur Proyek

```text
SORA/
├── admin/                  # Dashboard dan halaman admin
├── assets/                 # CSS, JS, gambar, font
│   ├── css/
│   ├── js/
│   ├── img/
│   └── fonts/
├── config/                 # Konfigurasi aplikasi
│   ├── koneksi.example.php # Template koneksi DB (salin menjadi koneksi.php)
│   └── midtrans.php        # Konfigurasi Midtrans (membaca env / file lokal)
├── data/                   # Data konten beranda
├── database/               # SQL schema, migrasi, dan seeder
├── includes/               # Komponen PHP bersama (header, footer, sesi, fungsi, dll.)
├── midtrans/               # Endpoint checkout/token/notifikasi Midtrans
├── pemberkasan/            # Alur upload & hasil pemberkasan
├── uploads/                # Direktori upload (isi di-ignore dari git)
├── index.php               # Beranda
├── masuk.php / daftar.php  # Autentikasi
├── tagihan.php             # Tagihan terpadu
├── pemberkasan.php         # Pemberkasan
├── laporan.php             # Pelaporan warga
├── riwayat.php             # Riwayat
├── notifikasi.php          # Notifikasi
├── bukti.php               # Bukti pembayaran
└── ...                     # Halaman layanan lainnya (pbb, pkb, bpjs, dll.)
```

## Cara Menjalankan (Lokal)

### Prasyarat
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL/MariaDB)
- PHP 8.x (disarankan, sesuai bawaan XAMPP terbaru)
- Browser modern

### Langkah Instalasi

1. **Clone repository**
   ```bash
   git clone https://github.com/hadzxcode/SORA.git
   ```

2. **Letakkan di direktori web server**
   - Pindahkan/salin folder `SORA` ke `C:\xampp\htdocs\` (Windows) atau direktori `htdocs` Anda.

3. **Jalankan Apache & MySQL**
   - Buka XAMPP Control Panel, lalu **Start** pada **Apache** dan **MySQL**.

4. **Buat database**
   - Buka `phpMyAdmin` (`http://localhost/phpmyadmin`).
   - Buat database baru bernama `db_sora`.
   - Import file: `database/db_sora.sql`.

5. **Konfigurasi koneksi database**
   - Salin `config/koneksi.example.php` menjadi `config/koneksi.php`.
   - Sesuaikan nilai host, port, nama database, user, dan password dengan environment lokal Anda.

   ```php
   const DB_HOST_BAWAAN = '127.0.0.1';
   const DB_PORT_BAWAAN = '3306';
   const DB_NAMA_BAWAAN = 'db_sora';
   const DB_USER_BAWAAN = 'root';
   const DB_PASS_BAWAAN = '';
   ```

   > Anda juga bisa menggunakan environment variable: `SORA_DB_HOST`, `SORA_DB_PORT`, `SORA_DB_NAMA`, `SORA_DB_USER`, `SORA_DB_PASS`.

6. **(Opsional) Konfigurasi Midtrans Sandbox**
   - Jika ingin mencoba fitur pembayaran, buat file `config/midtrans.local.php` (file ini di-ignore oleh git) berisi kredensial Sandbox Anda:
   ```php
   <?php
   if (!defined('MIDTRANS_SERVER_KEY')) { define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-xxxx'); }
   if (!defined('MIDTRANS_CLIENT_KEY')) { define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-xxxx'); }
   if (!defined('MIDTRANS_SIGNATURE_KEY')) { define('MIDTRANS_SIGNATURE_KEY', 'SB-Mid-server-xxxx'); }
   ```
   - Alternatif: set environment variable `SORA_MIDTRANS_SERVER_KEY`, `SORA_MIDTRANS_CLIENT_KEY`, `SORA_MIDTRANS_SIGNATURE_KEY`.

7. **Buka aplikasi**
   - Akses: `http://localhost/SORA/`

## Konfigurasi & Keamanan

- File yang berisi kredensial/kunci **tidak disertakan ke repository** (sudah diatur di `.gitignore`), antara lain:
  - `config/koneksi.php`
  - `config/midtrans.local.php`
  - `sora_backend_api_key.txt`
  - `.env` / `.env.*`
- Gunakan `config/koneksi.example.php` sebagai template konfigurasi.
- Password pengguna disimpan dalam bentuk hash (bukan plaintext).
- Proyek ini memakai **Midtrans Sandbox** — tidak ada uang sungguhan yang berpindah.

## Catatan Pengembangan

- Proyek ini dibangun sebagai prototipe/simulasi layanan daerah.
- Data APBD pada beranda adalah data contoh (dapat diubah melalui dashboard admin bila tabel tersedia).
- Dokumen PDF yang dihasilkan adalah contoh/simulasi, bukan dokumen resmi.

## Tim Pembuat

- **Jihad Al Qudsi** — Programmer ([@hadzxcode](https://github.com/hadzxcode))
- **Ali Akbar Jendral Nusantara** — UI/UX
- **Razzan Ichlasul Amal** — Project Manager

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran/prototipe. Silakan gunakan dan kembangkan sesuai kebutuhan.
