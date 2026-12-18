# Data dummy SORA (semua fiktif)

Jangan taruh berkas ini di dalam folder htdocs atau hosting, karena berisi password.

## Akun

| Peran | Nama | NIK (username) | Password |
|---|---|---|---|
| Admin | Admin SORA | 3319010101900001 | admin12345 |
| Warga | Budi Santoso | 3319020202950002 | warga12345 |
| Warga | Siti Aminah | 3319036005980003 | siti12345 |

## Tagihan milik Budi

| Modul | Yang diketik | Total | Jatuh tempo |
|---|---|---|---|
| PKB | wilayah `K`, nomor `1234`, akhir `AB` | Rp333.800 | 15 Februari 2027 |
| E-Tilang | jenis **Tilang di tempat**, `TLG-2026-0001` | Rp280.000 | 20 Desember 2026 |
| BPJS (Kelas II, 3 anggota, Okt-Des 2026) | `0001234567890` | Rp900.000 | 10 Oktober 2026 |
| Pajak Usaha (Warung Makan Sederhana, Nov 2026) | `P.1.0012345.19.001` | Rp2.500.000 | 15 Desember 2026 |

## Tagihan milik Siti

| Modul | Yang diketik | Total | Jatuh tempo |
|---|---|---|---|
| PKB | wilayah `K`, nomor `5678`, akhir `CD` | Rp578.000 | 30 November 2026 |
| E-Tilang | jenis **Tilang elektronik (ETLE)**, `ETLE-2026-0002` | Rp500.000 | 25 Desember 2026 |
| BPJS (Kelas I, 1 anggota, Des 2026) | `0009876543210` | Rp150.000 | 10 Desember 2026 |
| Pajak Usaha (Kedai Kopi Aminah, Okt 2026, ada denda) | `P.1.0023456.19.002` | Rp1.224.000 | 15 November 2026 |

## Kalau data tagihan belum ada

Jalankan berurutan, sekali saja, di browser:

1. http://localhost/sora/database/seeder.php (akun Admin, Budi, PKB)
2. http://localhost/sora/database/seeder_etilang.php
3. http://localhost/sora/database/seeder_bpjs.php
4. http://localhost/sora/database/seeder_siti.php (akun Siti dan kepemilikan tagihannya)
5. http://localhost/sora/database/seeder_pajak_usaha.php

## Banyak tagihan untuk uji
Jalankan seeder massal (aman diulang, yang sudah ada dilewati):

```
http://localhost/sora/database/seeder_banyak.php?jumlah=12
```

atau lewat terminal: `php database/seeder_banyak.php 12`.

Angka `jumlah` = jumlah tagihan baru per modul per warga (Budi dan Siti),
maksimal 50. Nilai 12 menghasilkan 96 tagihan baru: masing-masing 12 untuk
PKB, E-Tilang, BPJS, dan Pajak Usaha, untuk kedua warga.

Contoh pengenal hasil seeder:

| Modul | Yang diketik warga | Contoh |
|---|---|---|
| PKB | wilayah `K`, nomor `3001`, akhir `AA` | `K3001AA` |
| E-Tilang | nomor tilang, pilih jenis sesuai kode (`TLG` = di tempat, `ETLE` = ETLE) | `ETLE202600502` |
| BPJS | nomor kartu 13 digit | `0002100000001` |
| Pajak Usaha | NPWPD (titik boleh diabaikan) | `P.1.7000001.19.001` |

Sebagian tagihan sengaja diberi jatuh tempo lampau agar tampil sebagai
"Lewat jatuh tempo". Semua data tetap fiktif.