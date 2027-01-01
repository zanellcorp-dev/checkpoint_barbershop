/*
 * Pembaruan otomatis (polling): halaman meminta dirinya sendiri ke server tiap beberapa detik,
 * lalu hanya mengganti bagian yang berubah. Berhenti saat tab tidak terlihat.
 */
(function () {
    var normal = function (s) { return s.replace(/\s+/g, ' ').trim(); };

    window.liveToast = function (teks) {
        var wadah = document.getElementById('live-toast');
        if (!wadah) {
            wadah = document.createElement('div');
            wadah.id = 'live-toast';
            wadah.className = 'fixed top-4 right-4 z-[1000] space-y-2 print:hidden';
            document.body.appendChild(wadah);
        }
        var el = document.createElement('div');
        el.className = 'bg-[#0F172A] text-white text-xs font-medium px-4 py-3 rounded-lg shadow-lg cursor-pointer max-w-xs';
        el.textContent = teks;
        el.onclick = function () { el.remove(); };
        wadah.appendChild(el);
        setTimeout(function () { el.remove(); }, 8000);
    };

    // opts: selector, interval (ms), beforeSwap(lama, baru, doc), afterPoll(doc, berubah)
    window.livePoll = function (opts) {
        var sibuk = false;

        function tick() {
            if (document.hidden || sibuk) { return; }
            sibuk = true;
            fetch(location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (r) {
                // Sesi habis atau dialihkan ke halaman lain: muat ulang agar pengguna melihat halaman yang benar
                if (r.redirected && new URL(r.url).pathname !== location.pathname) { location.reload(); return null; }
                return r.ok ? r.text() : null;
            }).then(function (html) {
                if (!html) { return; }
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var lama = document.querySelector(opts.selector);
                var baru = doc.querySelector(opts.selector);
                if (!lama || !baru) { return; }
                var berubah = normal(lama.innerHTML) !== normal(baru.innerHTML);
                if (berubah) {
                    if (opts.beforeSwap) { opts.beforeSwap(lama, baru, doc); }
                    lama.innerHTML = baru.innerHTML;
                }
                if (opts.afterPoll) { opts.afterPoll(doc, berubah); }
            }).catch(function () { /* koneksi terputus sesaat: coba lagi pada putaran berikutnya */ })
              .then(function () { sibuk = false; });
        }

        setInterval(tick, opts.interval || 8000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick(); } });
    };
})();
