// Halaman "Bayar sekarang" sudah menyiapkan kode transaksi dan Snap token.
// Tombol langsung membuka popup Midtrans tanpa berpindah halaman.
(function () {
    const form = document.getElementById('form-bayar-snap');
    if (!form) return;

    const tombol = document.getElementById('bayar-snap');
    const pesan = document.getElementById('galat-snap');
    const kode = form.dataset.kode || '';
    const token = form.dataset.token || '';
    const halamanSelesai = form.dataset.selesai || 'tagihan.php';

    function tampilGalat(teks) {
        pesan.textContent = teks;
        pesan.hidden = false;
    }

    async function tungguSelesai() {
        for (let i = 0; i < 6; i++) {
            try {
                const jawaban = await fetch('midtrans/status.php?k=' + encodeURIComponent(kode));
                const hasil = await jawaban.json();
                if (hasil.pembayaran === 'berhasil') {
                    location.href = halamanSelesai + '?langkah=4&k=' + encodeURIComponent(kode);
                    return;
                }
                if (hasil.pembayaran && hasil.pembayaran !== 'pending') {
                    location.href = 'midtrans/checkout.php?k=' + encodeURIComponent(kode);
                    return;
                }
            } catch (err) {
                // Status belum tersedia; coba lagi.
            }
            await new Promise(function (selesai) { setTimeout(selesai, 1500); });
        }
        location.href = 'midtrans/checkout.php?k=' + encodeURIComponent(kode);
    }

    form.addEventListener('submit', function (acara) {
        acara.preventDefault();
        tombol.disabled = true;
        pesan.hidden = true;

        if (typeof snap === 'undefined') {
            tampilGalat('Snap.js gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
            tombol.disabled = false;
            return;
        }
        if (!token || !kode) {
            tampilGalat('Token pembayaran belum siap. Muat ulang halaman ini.');
            tombol.disabled = false;
            return;
        }

        snap.pay(token, {
            onSuccess: function () { tungguSelesai(); },
            onPending: function () { tungguSelesai(); },
            onError: function () {
                tampilGalat('Pembayaran ditolak Midtrans. Silakan coba lagi.');
                tombol.disabled = false;
            },
            onClose: function () { tombol.disabled = false; }
        });
    });
})();
