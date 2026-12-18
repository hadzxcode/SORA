const form = document.querySelector('.auth-form');

// Tombol LIHAT / TUTUP pada kolom password
document.querySelectorAll('.lihat').forEach(tombol => tombol.addEventListener('click', () => {
    const input = tombol.previousElementSibling;
    const terlihat = input.type === 'password';
    input.type = terlihat ? 'text' : 'password';
    tombol.textContent = terlihat ? 'TUTUP' : 'LIHAT';
    tombol.setAttribute('aria-pressed', terlihat);
}));

// Konfirmasi password harus sama (hanya ada di halaman Daftar)
const { password, konfirmasi } = form.elements;
if (konfirmasi) {
    const cocokkan = () => konfirmasi.setCustomValidity(konfirmasi.value === password.value ? '' : 'Password belum sama');
    password.addEventListener('input', cocokkan);
    konfirmasi.addEventListener('input', cocokkan);
}
