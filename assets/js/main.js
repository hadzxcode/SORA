const hero = document.querySelector('.hero');
const navbar = document.querySelector('.navbar');

/* ===== 1. PENANDA MELUNCUR (menu, tombol tahun, tab) ===== */

// Ukur tombol aktif, lalu kirim angkanya ke CSS
function geserPenanda(wadah) {
    const aktif = wadah?.querySelector('.aktif');
    if (!aktif) return;

    const jarakDalam = wadah.classList.contains('menu') ? parseFloat(getComputedStyle(aktif).paddingLeft) : 0;
    wadah.style.setProperty('--kiri', aktif.offsetLeft + 'px');
    wadah.style.setProperty('--lebar', aktif.offsetWidth - jarakDalam * 2 + 'px');
    wadah.style.setProperty('--tinggi', aktif.offsetHeight + 'px');
}

const geserSemua = () => document.querySelectorAll('.menu, .tahun, .tab-tombol').forEach(geserPenanda);

addEventListener('resize', geserSemua);
document.fonts.ready.then(geserSemua);

/* ===== 2. NAVBAR ===== */

const menu = document.querySelectorAll('.menu a');
const bagian = [...menu].map(a => a.hash && document.querySelector(a.hash));

// Navbar berbentuk kapsul sejak awal; garis bawah mengikuti bagian yang sedang dilihat
function aturNavbar() {
    navbar.classList.toggle('mengambang', scrollY > 10);
    if (!bagian.some(Boolean)) return; // bukan beranda

    let n = 0;
    bagian.forEach((b, i) => { if (b && b.getBoundingClientRect().top < 200) n = i; });
    if (innerHeight + scrollY >= document.body.scrollHeight - 2) n = menu.length - 1;
    menu.forEach((a, i) => a.classList.toggle('aktif', i === n));
    geserPenanda(menu[0].parentElement);
}

addEventListener('scroll', aturNavbar, { passive: true });
aturNavbar();

// Di beranda, menu cukup menggulir halus tanpa muat ulang
if (hero) {
    menu.forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const tujuan = a.hash && document.querySelector(a.hash);
        tujuan ? tujuan.scrollIntoView() : scrollTo(0, 0);
        history.replaceState(null, '', a.href);
    }));
}

// Tombol garis tiga (HP). Menutup lewat tautan, klik di luar, atau tombol Esc
const burger = document.querySelector('.burger');
const panelMenu = document.querySelector('.menu');

function bukaMenu(buka) {
    burger.setAttribute('aria-expanded', buka);
    panelMenu.classList.toggle('terbuka', buka);
}

if (burger) {
    burger.addEventListener('click', () => bukaMenu(burger.getAttribute('aria-expanded') !== 'true'));

    document.addEventListener('click', e => {
        if (!burger.contains(e.target) && (!panelMenu.contains(e.target) || e.target.closest('a'))) bukaMenu(false);
    });

    addEventListener('keydown', e => {
        if (e.key !== 'Escape' || !panelMenu.classList.contains('terbuka')) return;
        bukaMenu(false);
        burger.focus();
    });
}

/* ===== 3. SLIDE SHOW DAN PARALLAX ===== */

if (hero) {
    const slide = hero.querySelectorAll('.slide');
    const titik = hero.querySelectorAll('.titik button');
    let nomor = 0;
    let waktu;

    function tampilkan(n) {
        nomor = n % slide.length;
        slide.forEach((s, i) => s.classList.toggle('aktif', i === nomor));
        titik.forEach((t, i) => t.classList.toggle('aktif', i === nomor));
    }

    function putar() {
        clearInterval(waktu);
        waktu = setInterval(() => tampilkan(nomor + 1), 6000);
    }

    titik.forEach((t, i) => t.addEventListener('click', () => {
        tampilkan(i);
        putar();
    }));
    putar();

    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const paralaks = () => hero.style.setProperty('--p', Math.min(scrollY, 600) * .4 + 'px');
        addEventListener('scroll', paralaks, { passive: true });
        paralaks();
    }
}

/* ===== 4. BAGIAN HALAMAN MUNCUL HALUS ===== */

const pengamat = new IntersectionObserver(daftar => daftar.forEach(d => {
    if (!d.isIntersecting) return;
    d.target.classList.replace('sembunyi', 'muncul');
    pengamat.unobserve(d.target);
}), { threshold: 0.05 });

document.querySelectorAll('.isi section').forEach(s => {
    s.classList.add('sembunyi');
    pengamat.observe(s);
});

/* ===== 5. TAB TANYA JAWAB ===== */

const tombolTab = document.querySelectorAll('.tab-tombol button');

tombolTab.forEach(tombol => tombol.addEventListener('click', () => {
    tombolTab.forEach(t => t.classList.toggle('aktif', t === tombol));
    document.querySelectorAll('.tab-isi').forEach(isi => isi.hidden = isi.id !== tombol.dataset.tab);
    geserPenanda(tombol.parentElement);
}));

/* ===== 6. GANTI TAHUN TANPA MUAT ULANG ===== */

const tautanTahun = document.querySelectorAll('.tahun a');
const bagianGrafik = '.batang, .batang div, .rel, .rel div';
let tahunDiminta;

tautanTahun.forEach(a => a.addEventListener('click', async e => {
    e.preventDefault();
    tahunDiminta = a;
    tautanTahun.forEach(t => t.classList.toggle('aktif', t === a));
    geserPenanda(a.parentElement);

    try {
        const jawaban = await fetch(a.href);
        if (!jawaban.ok) throw new Error(jawaban.status);

        const halaman = new DOMParser().parseFromString(await jawaban.text(), 'text/html');
        const baru = halaman.querySelectorAll(bagianGrafik);
        if (tahunDiminta !== a) return; // sudah diklik tahun lain

        document.querySelectorAll(bagianGrafik).forEach((el, i) => {
            el.style.cssText = baru[i].style.cssText;
            el.title = baru[i].title;
        });
        history.replaceState(null, '', a.href);
    } catch {
        location.href = a.href; // cadangan: muat ulang biasa
    }
}));

/* ===== 7. KOTAK INFO GRAFIK ===== */

const info = document.body.appendChild(document.createElement('div'));
info.className = 'info-grafik';

const sembunyikanInfo = () => info.classList.remove('tampil');

function tampilkanInfo(el, x, y) {
    if (el.title) { // pindahkan title agar tooltip bawaan tidak muncul
        el.setAttribute('aria-label', el.title);
        el.removeAttribute('title');
    }

    const teks = el.getAttribute('aria-label');
    const [a, b] = teks.match(/\d+/g).map(Number);
    const persen = el.classList.contains('batang') ? b / a : a / b;

    info.textContent = teks.replace(', realisasi', '\nRealisasi').replace(': ', '\n')
        + '\nTercapai ' + Math.round(persen * 100) + '%';
    info.style.left = Math.min(Math.max(x, 100), innerWidth - 100) + 'px';
    info.style.top = y + 'px';
    info.classList.add('tampil');
}

document.querySelectorAll('.batang, .rel').forEach(el => {
    el.tabIndex = 0;
    el.addEventListener('pointermove', e => tampilkanInfo(el, e.clientX, e.clientY));
    el.addEventListener('pointerleave', sembunyikanInfo);
    el.addEventListener('blur', sembunyikanInfo);
    el.addEventListener('focus', () => {
        const k = el.getBoundingClientRect();
        tampilkanInfo(el, k.left + k.width / 2, k.top);
    });
});

addEventListener('scroll', sembunyikanInfo, { passive: true });