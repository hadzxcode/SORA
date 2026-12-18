# Integrasi Midtrans Sandbox — SORA

## Kredensial
Diambil dari `sora_backend_api_key.txt`:

| Kegunaan | Nilai | Letak di kode |
|---|---|---|
| Server key (request API) | `SB-Mid-server-J_-wES_Sj2u-U1UEcZ2-ZlyE` (baris **API Key**) | `config/midtrans.php` → `MIDTRANS_SERVER_KEY` |
| Signature key | `SB-Mid-server-H.iKJPTDRKL~yQt98-o26lJR` (baris **SERVER**) | `config/midtrans.php` → `MIDTRANS_SIGNATURE_KEY` |
| Client key | `SB-Mid-client-CFOMRZK6OJA5.PlLXm0O0-kn` | `config/midtrans.php` → `MIDTRANS_CLIENT_KEY` |

Baris `SERVER:...` memang tidak bisa dipakai untuk request API (401), tetapi
**dipakai Midtrans untuk menandatangani notifikasi dan status**. Keduanya milik satu
akun sandbox. Verifikasi menerima tanda tangan dari salah satu kunci sebagai cadangan.

Nilai bisa ditimpa lewat environment variable `SORA_MIDTRANS_SERVER_KEY`,
`SORA_MIDTRANS_SIGNATURE_KEY`, `SORA_MIDTRANS_CLIENT_KEY`, dan
`SORA_MIDTRANS_NOTIFICATION_URL`.

Server key hanya dipakai di server (cURL ke API Midtrans). Yang dikirim ke browser
hanyalah client key untuk `snap.js`.

## Alur pembayaran
1. Saat halaman **Bayar sekarang** (langkah 3) dibuka, `siap_checkout_midtrans()`
   membuat (atau memakai kembali) transaksi `pending` dan menampilkan **kode transaksi**,
   **status**, dan **total** langsung di halaman tersebut.
2. `bayar_midtrans()` mengubah tagihan menjadi `menunggu` dan meminta Snap token ke
   `snap/v1/transactions`. Token disimpan di sesi dan ditaruh di atribut `data-token` form.
3. `assets/js/midtrans.js` memakai token itu untuk `snap.pay()` saat tombol ditekan,
   sehingga popup Midtrans langsung muncul di halaman modul tanpa pindah halaman.
4. Pengguna memilih metode di popup tersebut.
5. Setelah selesai, skrip menanyakan `midtrans/status.php?k=<order_id>` beberapa kali
   sampai status final, lalu mengarahkan ke langkah 4 modul.
6. Webhook `midtrans/notification.php` juga memproses notifikasi Midtrans. Keduanya
   memakai `midtrans_proses()` sehingga idempoten.
7. Saat status `settlement`/`capture`, pembayaran menjadi `berhasil`, tagihan `lunas`,
   dan `bukti_bayar` diterbitkan. Halaman langkah 4 tiap modul tetap memakai bukti itu.

`midtrans/checkout.php` kini hanya dipakai sebagai halaman pemulihan (misalnya sesi
token hilang atau status belum final setelah beberapa kali pengecekan).

## Menjalankan
1. Nyalakan Apache + MySQL di XAMPP, pastikan `db_sora` sudah dibuat dan seeder dijalankan.
2. Pastikan ekstensi PHP `curl` aktif (XAMPP biasanya sudah aktif). Ada fallback
   `file_get_contents` bila tidak aktif.
3. Buka `http://localhost/sora/tagihan.php`, pilih tagihan, lalu klik **Bayar sekarang**.
   Jendela Midtrans langsung terbuka dari halaman tersebut; tidak ada halaman perantara.
4. Internet harus tersedia karena `snap.js` dimuat dari domain Midtrans.

## Pemilihan metode
Di langkah 3 tidak ada pilihan metode lagi. Cukup klik **Bayar sekarang**, lalu semua
metode yang tersedia (QRIS, VA, e-wallet, kartu, dll.) dipilih sendiri di popup Snap.
Payload Snap sengaja tidak mengirim `enabled_payments`, dan kolom `metode_bayar`
menyimpan nilai `midtrans`.

Database lama perlu menjalankan `database/migrasi_midtrans.php` sekali agar kolom
`metode_bayar` menerima nilai `credit_card` dan `midtrans`.

## Kartu uji sandbox
Di popup Snap pilih tab kartu, lalu isi:

| Kartu | Hasil |
|---|---|
| `4811 1111 1111 1114` | Berhasil |
| `4911 1111 1111 1113` | Ditolak (deny) |

Tanggal kedaluwarsa bebas di masa depan, CVV `123`, nama bebas.

## Bukti bayar dan PDF
Setelah pembayaran berhasil, bukti dibuat otomatis oleh `midtrans_proses()`.
Bukti bisa dilihat di:

- Halaman **Selesai** tiap modul (tombol **Lihat bukti** dan **Unduh PDF**),
- `riwayat.php` (tautan **Bukti bayar** dan **PDF**),
- `bukti.php` (tombol **Unduh PDF** dan **Cetak halaman**).

`bukti_pdf.php` menghasilkan berkas PDF A4 asli (nama file
`bukti-bayar-<kode-transaksi>.pdf`) memakai generator di `includes/pdf.php`.
Generator ini memakai font standar Helvetica, jadi tidak perlu memasang library
atau ekstensi tambahan. Teks non-ASCII diterjemahkan ke ASCII agar tetap terbaca.

## Webhook (opsional untuk lokal, wajib untuk produksi)
Midtrans tidak dapat mengakses `localhost`. Saat di-hosting, daftarkan:

```
https://<domain>/sora/midtrans/notification.php
```

di menu **Settings → Configuration → Notification URL** dashboard Midtrans.
Payload Snap sudah menyertakan URL ini otomatis lewat `sora_base_url()`.

Untuk menguji webhook dari lokal, gunakan tunnel (mis. `ngrok http 80`), lalu set:

```
SORA_MIDTRANS_NOTIFICATION_URL=https://<id>.ngrok-free.app/sora/midtrans/notification.php
```

Sambil menunggu webhook, pengecekan status dilakukan server-ke-server ke Midtrans.

## Sinkronisasi manual
Bila transaksi sudah lunas di Midtrans tetapi di SORA masih `pending` (misalnya
webhook tidak tercapai atau sesi ditutup sebelum pengecekan selesai), jalankan:

```
php database/sinkron_midtrans.php
```

atau buka `http://localhost/sora/database/sinkron_midtrans.php`.
Script ini hanya menanyakan transaksi yang masih `pending`, memverifikasi signature,
lalu memperbarui `pembayaran`, `tagihan`, dan `bukti_bayar`. Aman dijalankan ulang.

## Tampilan dan ganti metode
- Halaman checkout berada di subfolder `midtrans/`, sehingga `header.php` menyisipkan
  `<base href=".../sora/">`. Jangan menghapusnya, kalau tidak CSS, gambar, dan menu
  akan rusak seperti halaman tanpa style.
- Jika popup Snap tidak muncul (misalnya diblokir browser), klik tautan
  **Buka halaman pembayaran Midtrans di tab baru** di halaman checkout.
- Status `menunggu` tidak mengunci tagihan. Kembali ke langkah 2/3 modul, pilih metode
  lain, lalu bayar lagi — transaksi lama otomatis dibatalkan. Tombol **Batalkan & ulangi**
  di checkout juga mengembalikan tagihan ke `belum_bayar`.

## Pemecahan masalah
- **"item_details Name is too long"** → nama item dibatasi 50 karakter oleh Midtrans.
  `bayar_midtrans()` sudah memotongnya otomatis.
- **HTTP 401 dari Midtrans** → server key salah. Ganti di `config/midtrans.php`.
- **"There was a problem in the JSON you submitted"** → pastikan body JSON valid
  (tanpa BOM) bila menguji lewat curl.
- **Status tetap menunggu** → klik **Cek status**, atau cek `error_log` PHP untuk
  pesan signature tidak valid.
- **Transaksi 404 di Status API** → transaksi Snap belum diselesaikan; masihnormal.
- **Tagihan tetap `menunggu` setelah dibatalkan** → tombol **Batalkan & ulangi**
  di checkout mengembalikannya ke `belum_bayar`.
