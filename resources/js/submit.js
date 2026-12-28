// Tombol kirim hanya bisa ditekan sekali. Halaman dari tombol kembali dimuat ulang supaya bisa dipakai lagi.
document.addEventListener('submit', (e) => setTimeout(() => e.target.querySelectorAll('button:not([type=button])').forEach((b) => (b.disabled = true))));
addEventListener('pageshow', (e) => e.persisted && location.reload());
