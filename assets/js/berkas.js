/* Unggah KTP/KK untuk pengajuan SKTM dan perbaikan revisi.
   Berkas dikirim lewat AJAX ke pemberkasan/upload.php, lalu disimpan di sesi PHP. */
(function () {
    'use strict';

    const MAKS = 40 * 1024 * 1024;
    const EKSTENSI = ['jpg', 'jpeg', 'png', 'pdf'];
    const ENDPOINT = 'pemberkasan/upload.php';

    function elemenGalat(form) {
        return (form && form.querySelector('#galat-unggah, [data-galat-unggah]'))
            || document.getElementById('galat-unggah');
    }

    function tampilkanGalat(form, pesan) {
        const elemen = elemenGalat(form);
        if (!elemen) {
            window.alert(pesan);
            return;
        }
        elemen.textContent = pesan;
        elemen.hidden = false;
    }

    function sembunyikanGalat(form) {
        const elemen = elemenGalat(form);
        if (elemen) {
            elemen.textContent = '';
            elemen.hidden = true;
        }
    }

    function isiDropzone(zone) {
        const isi = zone.querySelector('.dropzone-isi');
        return isi ? isi.innerHTML : '';
    }

    function tulisIsi(zone, html) {
        const isi = zone.querySelector('.dropzone-isi');
        if (isi) {
            isi.innerHTML = html;
        }
    }

    function tulisHasil(zone, teksUtama, teksKecil, ikon) {
        const isi = zone.querySelector('.dropzone-isi');
        if (!isi) {
            return;
        }
        isi.textContent = '';

        if (ikon) {
            const bulat = document.createElement('span');
            bulat.className = 'ikon-plus';
            bulat.textContent = ikon;
            isi.appendChild(bulat);
        }

        const utama = document.createElement('strong');
        utama.textContent = teksUtama;
        isi.appendChild(utama);

        if (teksKecil) {
            const kecil = document.createElement('span');
            kecil.textContent = teksKecil;
            isi.appendChild(kecil);
        }
    }

    async function unggah(zone, file, form) {
        if (zone.classList.contains('mengunggah')) {
            return;
        }
        sembunyikanGalat(form);

        const ekstensi = (file.name.split('.').pop() || '').toLowerCase();
        if (!EKSTENSI.includes(ekstensi)) {
            tampilkanGalat(form, 'Format berkas harus JPG, PNG, atau PDF.');
            return;
        }
        if (file.size <= 0 || file.size > MAKS) {
            tampilkanGalat(form, 'Ukuran berkas maksimal 40 MB.');
            return;
        }

        const csrf = form.querySelector('input[name="csrf"]');
        if (!csrf || !csrf.value) {
            tampilkanGalat(form, 'Sesi formulir habis. Muat ulang halaman lalu coba lagi.');
            return;
        }

        const data = new FormData();
        data.append('csrf', csrf.value);
        data.append('slot', zone.dataset.slot);
        data.append('ctx', zone.dataset.ctx || 'sktm');
        if (zone.dataset.ctx === 'revisi') {
            data.append('no', zone.dataset.no || '');
        }
        data.append('file', file);

        const input = zone.querySelector('input[type="file"]');
        const keadaanAwal = {
            html: isiDropzone(zone),
            terisi: zone.classList.contains('terisi'),
        };

        zone.classList.add('mengunggah');
        tulisHasil(zone, 'Mengunggah...', file.name, '…');

        try {
            const jawaban = await fetch(ENDPOINT, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            });
            let hasil;
            try {
                hasil = await jawaban.json();
            } catch (err) {
                throw new Error('Unggah gagal. Muat ulang halaman lalu coba lagi.');
            }
            if (!jawaban.ok || !hasil.ok) {
                throw new Error(hasil.pesan || 'Berkas gagal diunggah. Coba lagi.');
            }

            tulisHasil(zone, hasil.nama || file.name, 'Berhasil diunggah · ' + (hasil.ukuran || ''), '');
            zone.classList.add('terisi');
            // Kosongkan input agar file tidak ikut terkirim lagi saat formulir disubmit.
            if (input) {
                input.value = '';
            }
            sembunyikanGalat(form);
        } catch (err) {
            tulisIsi(zone, keadaanAwal.html);
            zone.classList.toggle('terisi', keadaanAwal.terisi);
            if (input) {
                input.value = '';
            }
            tampilkanGalat(form, err.message || 'Berkas gagal diunggah. Coba lagi.');
        } finally {
            zone.classList.remove('mengunggah');
        }
    }

    const daftarForm = new Set();

    document.querySelectorAll('.dropzone[data-slot]').forEach(function (zone) {
        const form = zone.closest('form');
        const input = zone.querySelector('input[type="file"]');
        if (!form || !input) {
            return;
        }

        zone.tabIndex = 0;
        zone.setAttribute('role', 'button');
        const label = zone.querySelector('strong');
        zone.setAttribute('aria-label', (label ? label.textContent : 'Pilih berkas') + '. Klik atau seret berkas ke sini.');

        zone.addEventListener('click', function (event) {
            if (event.target !== input) {
                input.click();
            }
        });

        zone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                input.click();
            }
        });

        input.addEventListener('change', function () {
            const berkas = input.files && input.files[0];
            if (berkas) {
                unggah(zone, berkas, form);
            }
        });

        ['dragenter', 'dragover'].forEach(function (jenis) {
            zone.addEventListener(jenis, function (event) {
                event.preventDefault();
                event.stopPropagation();
                zone.classList.add('tarik');
            });
        });

        ['dragleave', 'drop'].forEach(function (jenis) {
            zone.addEventListener(jenis, function (event) {
                event.preventDefault();
                event.stopPropagation();
                zone.classList.remove('tarik');
            });
        });

        zone.addEventListener('drop', function (event) {
            const berkas = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
            if (berkas) {
                unggah(zone, berkas, form);
            }
        });

        daftarForm.add(form);
    });

    daftarForm.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const daftar = Array.prototype.slice.call(form.querySelectorAll('.dropzone[data-slot]'));
            if (!daftar.length) {
                return;
            }
            if (daftar.some(function (z) { return z.classList.contains('mengunggah'); })) {
                event.preventDefault();
                tampilkanGalat(form, 'Tunggu unggahan selesai terlebih dahulu.');
                return;
            }

            const revisi = daftar.some(function (z) { return z.dataset.ctx === 'revisi'; });
            const siap = daftar.filter(function (z) { return z.classList.contains('terisi'); });

            if (revisi) {
                const dataBerubah = Array.prototype.some.call(
                    form.querySelectorAll('[data-revisi-field]'),
                    function (field) { return field.value !== (field.dataset.original || ''); }
                );
                if (!siap.length && !dataBerubah) {
                    event.preventDefault();
                    tampilkanGalat(form, 'Ubah data sesuai catatan admin atau unggah dokumen pengganti.');
                }
                return;
            }

            if (siap.length < daftar.length) {
                const belum = daftar
                    .filter(function (z) { return !z.classList.contains('terisi'); })
                    .map(function (z) {
                        return z.dataset.label || (z.dataset.slot === 'kk' ? 'KK' : (z.dataset.slot === 'bukti_usaha' ? 'bukti usaha' : 'KTP'));
                    });
                event.preventDefault();
                tampilkanGalat(form, 'Unggah ' + belum.join(' dan ') + ' terlebih dahulu.');
            }
        });
    });
})();
