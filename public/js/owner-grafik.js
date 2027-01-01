// Bantuan bersama untuk grafik di halaman owner (dipakai bersama Chart.js).
const WARNA = ['#1D4E89', '#E11D48', '#F59E0B', '#10B981', '#8B5CF6', '#64748B'];
document.querySelectorAll('[class*="warna-"]').forEach(el => {
    const n = parseInt(el.className.match(/warna-(\d+)/)[1], 10);
    el.style.backgroundColor = WARNA[n % WARNA.length];
});
const rp = v => 'Rp' + Number(v).toLocaleString('id-ID');
const singkat = v => v >= 1e6 ? (v / 1e6).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' jt' : (v >= 1e3 ? (v / 1e3).toLocaleString('id-ID') + ' rb' : v);
