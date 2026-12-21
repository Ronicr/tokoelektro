/* ElektroStok - layar kasir (POS). Server tetap menjadi penentu akhir harga & stok. */
(function () {
    'use strict';

    var cfg = window.POS_CONFIG || {};
    var products = cfg.products || [];
    var byId = {};
    products.forEach(function (p) { byId[p.id] = p; });

    function $(id) { return document.getElementById(id); }
    var el = {
        form: $('pos-form'), search: $('pos-search'), list: $('pos-products'), cart: $('pos-cart'),
        empty: $('pos-empty'), count: $('pos-count'), discount: $('discount'), method: $('payment_method'),
        paid: $('paid_amount'), paidGroup: $('paid-group'), submit: $('pos-submit'), exact: $('btn-exact'),
        sSubtotal: $('sum-subtotal'), sDiscount: $('sum-discount'), sTotal: $('sum-total'),
        sChange: $('sum-change'), sChangeLabel: $('sum-change-label')
    };
    if (!el.form) { return; }

    var cart = []; // [{id: 1, qty: 2}]

    function toInt(v) { return parseInt(v, 10) || 0; }
    function fmt(n) { return 'Rp ' + String(Math.round(Number(n) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function availableStock(p) { return Number.isFinite(Number(p.available_stock)) ? Number(p.available_stock) : Number(p.stock || 0); }
    function findLine(id) {
        for (var i = 0; i < cart.length; i++) { if (cart[i].id === id) { return cart[i]; } }
        return null;
    }
    function subtotal() {
        return cart.reduce(function (sum, l) { return sum + byId[l.id].price * l.qty; }, 0);
    }
    function discountValue() {
        return Math.max(0, Math.min(toInt(el.discount.value), subtotal()));
    }

    function filtered() {
        var term = (el.search.value || '').trim().toLowerCase();
        return products.filter(function (p) {
            return !term || (p.name + ' ' + p.sku + ' ' + (p.brand || '')).toLowerCase().indexOf(term) !== -1;
        });
    }

    function renderProducts() {
        var rows = filtered().slice(0, 60);
        if (!rows.length) {
            el.list.innerHTML = '<tr><td colspan="4" class="empty-state"><i class="bi bi-search"></i>Produk tidak ditemukan.</td></tr>';
            return;
        }
        el.list.innerHTML = rows.map(function (p) {
            var line = findLine(p.id);
            var left = availableStock(p) - (line ? line.qty : 0);
            return '<tr>' +
                '<td><div class="fw-semibold">' + esc(p.name) + '</div>' +
                '<div class="small text-muted">' + esc(p.sku) + (p.brand ? ' &middot; ' + esc(p.brand) : '') + '</div></td>' +
                '<td class="text-end text-nowrap">' + fmt(p.price) + '</td>' +
                '<td class="text-center"><span class="badge ' + (left <= 0 ? 'text-bg-secondary' : 'text-bg-success') + '">' + left + '</span></td>' +
                '<td class="text-end"><button type="button" class="btn btn-sm btn-primary" data-add="' + p.id + '"' +
                (left <= 0 ? ' disabled' : '') + ' title="Tambah ke keranjang"><i class="bi bi-plus-lg"></i></button></td>' +
                '</tr>';
        }).join('');
    }

    function renderCart() {
        el.count.textContent = cart.length;
        el.empty.style.display = cart.length ? 'none' : 'block';
        el.cart.innerHTML = cart.map(function (l, i) {
            var p = byId[l.id];
            var serialField = p.tracks_serial
                ? '<div class="mt-2"><label class="form-label small mb-1" for="serial-' + p.id + '">Serial Number / IMEI (' + l.qty + ' unit)</label>' +
                    '<input type="text" class="form-control form-control-sm" id="serial-' + p.id + '" name="items[' + i + '][serial_numbers]" data-serial="' + p.id + '" value="' + esc(l.serials || '') + '" list="serial-options-' + p.id + '" placeholder="Masukkan IMEI dipisahkan koma" required>' +
                    '<datalist id="serial-options-' + p.id + '">' + (p.available_serials || []).map(function (sn) { return '<option value="' + esc(sn) + '">'; }).join('') + '</datalist>' +
                    '<div class="form-text">Pilih nomor dari daftar atau masukkan tepat ' + l.qty + ' nomor seri, pisahkan dengan koma.</div></div>'
                : '';
            return '<div class="pos-line">';
                '<input type="hidden" name="items[' + i + '][product_id]" value="' + p.id + '">' +
                '<div class="d-flex justify-content-between gap-2">' +
                '<div class="fw-semibold">' + esc(p.name) + '</div>' +
                '<button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove="' + p.id + '" title="Hapus"><i class="bi bi-x-lg"></i></button>' +
                '</div>' +
                '<div class="d-flex align-items-center justify-content-between gap-2 mt-1">' +
                '<div class="small text-muted text-nowrap">' + fmt(p.price) + ' &times;</div>' +
                '<input type="number" class="form-control form-control-sm text-center" style="width:84px" min="1" max="' + p.stock + '"' +
                ' name="items[' + i + '][quantity]" value="' + l.qty + '" data-qty="' + p.id + '">' +
                '<div class="fw-semibold text-end text-nowrap" style="min-width:110px" data-line-total="' + p.id + '">' + fmt(p.price * l.qty) + '</div>' +
                '</div>' + serialField + '</div>';
        }).join('');
        recalc();
    }

    function recalc() {
        var sub = subtotal();
        var disc = discountValue();
        var total = sub - disc;
        var cash = el.method.value === 'tunai';
        var paid = cash ? toInt(el.paid.value) : total;

        el.paidGroup.style.display = cash ? 'block' : 'none';
        el.paid.required = cash;
        el.sSubtotal.textContent = fmt(sub);
        el.sDiscount.textContent = '- ' + fmt(disc);
        el.sTotal.textContent = fmt(total);

        if (cash) {
            var diff = paid - total;
            el.sChangeLabel.textContent = diff >= 0 ? 'Kembalian' : 'Kurang';
            el.sChange.textContent = fmt(Math.abs(diff));
            el.sChange.className = diff >= 0 ? 'fw-bold text-success' : 'fw-bold text-danger';
        } else {
            el.sChangeLabel.textContent = 'Kembalian';
            el.sChange.textContent = fmt(0);
            el.sChange.className = 'fw-bold';
        }

        el.submit.disabled = !(cart.length > 0 && (!cash || paid >= total));

        var mbCount = $('mbar-count'), mbTotal = $('mbar-total');
        if (mbCount) { mbCount.textContent = cart.length; }
        if (mbTotal) { mbTotal.textContent = fmt(total); }
    }

    function addToCart(id) {
        var p = byId[id];
        if (!p) { return; }
        var line = findLine(id);
        if (!line) {
            cart.push({ id: id, qty: 1 });
        } else if (line.qty < availableStock(p)) {
            line.qty += 1;
        }
        renderProducts();
        renderCart();
    }

    // ---- Event: daftar produk ----
    el.list.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add]');
        if (btn) { addToCart(toInt(btn.getAttribute('data-add'))); }
    });
    el.search.addEventListener('input', renderProducts);
    // Enter di kolom cari (mis. dari barcode scanner) menambahkan produk teratas
    el.search.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var first = filtered()[0];
            if (first) { addToCart(first.id); el.search.select(); }
        }
    });
    // Enter di kolom lain tidak boleh mengirim form secara tidak sengaja
    el.form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.id !== 'pos-search') {
            e.preventDefault();
        }
    });

    // ---- Event: keranjang ----
    el.cart.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (!btn) { return; }
        var id = toInt(btn.getAttribute('data-remove'));
        cart = cart.filter(function (l) { return l.id !== id; });
        renderProducts();
        renderCart();
    });
    el.cart.addEventListener('input', function (e) {
        var serialInput = e.target.closest('[data-serial]');
        if (serialInput) {
            var serialLine = findLine(toInt(serialInput.getAttribute('data-serial')));
            if (serialLine) { serialLine.serials = serialInput.value; }
            return;
        }
        var input = e.target.closest('[data-qty]');
        if (!input) { return; }
        var id = toInt(input.getAttribute('data-qty'));
        var p = byId[id];
        var line = findLine(id);
        line.qty = Math.max(1, Math.min(toInt(input.value) || 1, availableStock(p)));
        var totalCell = el.cart.querySelector('[data-line-total="' + id + '"]');
        if (totalCell) { totalCell.textContent = fmt(p.price * line.qty); }
        renderProducts();
        recalc();
    });
    el.cart.addEventListener('change', function (e) {
        var input = e.target.closest('[data-qty]');
        if (input) { input.value = findLine(toInt(input.getAttribute('data-qty'))).qty; }
    });

    // ---- Event: pembayaran ----
    el.discount.addEventListener('input', recalc);
    el.discount.addEventListener('change', function () { el.discount.value = discountValue(); recalc(); });
    el.paid.addEventListener('input', recalc);
    el.method.addEventListener('change', recalc);
    if (el.exact) {
        el.exact.addEventListener('click', function () {
            el.paid.value = subtotal() - discountValue();
            recalc();
        });
    }

    // Cegah transaksi ganda akibat klik dua kali
    el.form.addEventListener('submit', function () {
        setTimeout(function () {
            el.submit.disabled = true;
            el.submit.innerHTML = 'Menyimpan...';
        }, 0);
    });

    // ---- Pulihkan keranjang bila validasi server gagal (old input) ----
    var oldRows = cfg.old || [];
    if (!Array.isArray(oldRows)) { oldRows = Object.keys(oldRows).map(function (k) { return oldRows[k]; }); }
    oldRows.forEach(function (row) {
        var id = toInt(row.product_id);
        var p = byId[id];
        if (p && !findLine(id)) {
            cart.push({ id: id, qty: Math.max(1, Math.min(toInt(row.quantity) || 1, availableStock(p))), serials: row.serial_numbers || '' });
        }
    });

    renderProducts();
    renderCart();
})();
