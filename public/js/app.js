// Utilitas umum
window.fmtRp = function (n) {
    n = Math.round(Number(n) || 0);
    const s = Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return (n < 0 ? '-' : '') + 'Rp ' + s;
};
window.fmtNum = function (n) {
    n = Math.round(Number(n) || 0);
    return (n < 0 ? '-' : '') + Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};
window.parseNum = function (v) {
    if (typeof v === 'number') return v;
    v = String(v || '').trim();
    const neg = v.startsWith('-');
    const digits = v.replace(/[,.]\d{1,2}$/, '').replace(/[^\d]/g, '');
    return (neg ? -1 : 1) * (parseInt(digits || '0', 10));
};

document.addEventListener('DOMContentLoaded', function () {
    // Input uang: tampilkan pemisah ribuan saat mengetik
    document.addEventListener('input', function (e) {
        if (!e.target.classList.contains('money-input')) return;
        const el = e.target;
        const raw = parseNum(el.value);
        const neg = el.value.trim().startsWith('-');
        el.value = (neg && raw === 0) ? '-' : (raw === 0 && el.value.trim() === '' ? '' : fmtNum(raw));
    });

    // Sidebar mobile
    const toggle = document.getElementById('sidebarToggle');
    if (toggle) toggle.addEventListener('click', () => document.querySelector('.sidebar').classList.toggle('show'));

    // Konfirmasi
    document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
        if (!confirm(f.dataset.confirm)) e.preventDefault();
    }));

    // Pilihan siswa/orang tua dengan pencarian
    document.querySelectorAll('select[data-lookup]').forEach(initLookup);
    document.querySelectorAll('select.tom').forEach(el => new TomSelect(el, {maxOptions: 500}));

    // Pilih semua checkbox
    document.querySelectorAll('[data-check-all]').forEach(master => {
        master.addEventListener('change', () => {
            document.querySelectorAll(master.dataset.checkAll).forEach(cb => {
                if (!cb.disabled && cb.closest('tr')?.style.display !== 'none') cb.checked = master.checked;
                cb.dispatchEvent(new Event('change', {bubbles: true}));
            });
        });
    });
});

window.initLookup = function (el) {
    if (el.tomselect) return el.tomselect;
    return new TomSelect(el, {
        valueField: 'id', labelField: 'text', searchField: ['text'],
        maxOptions: 50, preload: 'focus', loadThrottle: 250,
        load: function (query, cb) {
            fetch(el.dataset.lookup + '?q=' + encodeURIComponent(query))
                .then(r => r.json()).then(j => cb(j)).catch(() => cb());
        },
        render: {
            option: (d, esc) => '<div>' + esc(d.text) + (d.sub ? '<div class="small text-muted">' + esc(d.sub) + '</div>' : '') + '</div>',
            no_results: () => '<div class="no-results p-2 text-muted">Tidak ditemukan</div>',
        },
    });
};
