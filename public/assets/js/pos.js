/* ElektroStok POS: server tetap menjadi sumber kebenaran harga, stok, dan serial. */
(function () {
    'use strict';

    var cfg = window.POS_CONFIG || {};
    var products = cfg.products || [];
    var byId = {};
    products.forEach(function (product) { byId[product.id] = product; });

    function $(id) { return document.getElementById(id); }
    var el = {
        form: $('pos-form'), search: $('pos-search'), list: $('pos-products'), cart: $('pos-cart'), channel: $('channel'), proofGroup: $('payment-proof-group'),
        empty: $('pos-empty'), count: $('pos-count'), discount: $('discount'), method: $('payment_method'),
        paid: $('paid_amount'), paidGroup: $('paid-group'), submit: $('pos-submit'), exact: $('btn-exact'),
        sSubtotal: $('sum-subtotal'), sDiscount: $('sum-discount'), sTotal: $('sum-total'),
        sChange: $('sum-change'), sChangeLabel: $('sum-change-label')
    };
    if (!el.form) return;

    var cart = [];

    function toInt(value) { return parseInt(value, 10) || 0; }
    function availableStock(product) {
        return Number.isFinite(Number(product.available_stock))
            ? Number(product.available_stock)
            : Number(product.stock || 0);
    }
    function fmt(value) {
        return 'Rp ' + String(Math.round(Number(value) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }
    function findLine(id) {
        for (var i = 0; i < cart.length; i++) {
            if (cart[i].id === id) return cart[i];
        }
        return null;
    }
    function subtotal() {
        return cart.reduce(function (sum, line) {
            return sum + byId[line.id].price * line.qty;
        }, 0);
    }
    function discountValue() {
        return Math.max(0, Math.min(toInt(el.discount.value), subtotal()));
    }
    function filtered() {
        var term = (el.search.value || '').trim().toLowerCase();
        return products.filter(function (product) {
            return !term || (product.name + ' ' + product.sku + ' ' + (product.brand || '')).toLowerCase().indexOf(term) !== -1;
        });
    }

    function renderProducts() {
        var rows = filtered().slice(0, 60);
        if (!rows.length) {
            el.list.innerHTML = '<tr><td colspan="4" class="empty-state"><i class="bi bi-search"></i>Produk tidak ditemukan.</td></tr>';
            return;
        }
        el.list.innerHTML = rows.map(function (product) {
            var line = findLine(product.id);
            var left = availableStock(product) - (line ? line.qty : 0);
            return '<tr>' +
                '<td><div class="fw-semibold">' + esc(product.name) + '</div>' +
                '<div class="small text-muted">' + esc(product.sku) + (product.brand ? ' &middot; ' + esc(product.brand) : '') + '</div></td>' +
                '<td class="text-end text-nowrap">' + fmt(product.price) + '</td>' +
                '<td class="text-center"><span class="badge ' + (left <= 0 ? 'text-bg-secondary' : 'text-bg-success') + '">' + left + '</span></td>' +
                '<td class="text-end"><button type="button" class="btn btn-sm btn-primary" data-add="' + product.id + '"' +
                (left <= 0 ? ' disabled' : '') + ' title="Tambah ke keranjang"><i class="bi bi-plus-lg"></i></button></td>' +
                '</tr>';
        }).join('');
    }

    function renderCart() {
        el.count.textContent = cart.length;
        el.empty.style.display = cart.length ? 'none' : 'block';
        el.cart.innerHTML = cart.map(function (line, index) {
            var product = byId[line.id];
            var serialField = '';
            if (product.tracks_serial) {
                var options = (product.available_serials || []).map(function (serial) {
                    return '<option value="' + esc(serial) + '"></option>';
                }).join('');
                serialField = '<div class="mt-2">' +
                    '<label class="form-label small mb-1" for="serial-' + product.id + '">Serial Number / IMEI (' + line.qty + ' unit)</label>' +
                    '<input type="text" class="form-control form-control-sm" id="serial-' + product.id + '"' +
                    ' name="items[' + index + '][serial_numbers]" data-serial="' + product.id + '"' +
                    ' value="' + esc(line.serials || '') + '" list="serial-options-' + product.id + '"' +
                    ' placeholder="Masukkan IMEI dipisahkan koma" required>' +
                    '<datalist id="serial-options-' + product.id + '">' + options + '</datalist>' +
                    '<div class="form-text">Pilih nomor tersedia atau masukkan tepat ' + line.qty + ' nomor, pisahkan dengan koma.</div>' +
                    '</div>';
            }

            return '<div class="pos-line">' +
                '<input type="hidden" name="items[' + index + '][product_id]" value="' + product.id + '">' +
                '<div class="d-flex justify-content-between gap-2">' +
                '<div class="fw-semibold">' + esc(product.name) + '</div>' +
                '<button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove="' + product.id + '" title="Hapus"><i class="bi bi-x-lg"></i></button>' +
                '</div>' +
                '<div class="d-flex align-items-center justify-content-between gap-2 mt-1">' +
                '<div class="small text-muted text-nowrap">' + fmt(product.price) + ' &times;</div>' +
                '<input type="number" class="form-control form-control-sm text-center" style="width:84px" min="1" max="' + availableStock(product) + '"' +
                ' name="items[' + index + '][quantity]" value="' + line.qty + '" data-qty="' + product.id + '">' +
                '<div class="fw-semibold text-end text-nowrap" style="min-width:110px" data-line-total="' + product.id + '">' + fmt(product.price * line.qty) + '</div>' +
                '</div>' + serialField + '</div>';
        }).join('');
        recalc();
    }

    function recalc() {
        var sub = subtotal();
        var disc = discountValue();
        var total = sub - disc;
        var online = el.channel && el.channel.value === 'ONLINE';
        var cashOption = el.method.querySelector('option[value="tunai"]');
        if (cashOption) cashOption.disabled = online;
        if (online && el.method.value === 'tunai') el.method.value = 'qris';
        var cash = !online && el.method.value === 'tunai';
        var paid = cash ? toInt(el.paid.value) : total;

        el.paidGroup.style.display = cash ? 'block' : 'none';
        el.paid.required = cash;
        if (el.proofGroup) el.proofGroup.style.display = online ? 'block' : 'none';
        el.sSubtotal.textContent = fmt(sub);
        el.sDiscount.textContent = '- ' + fmt(disc);
        el.sTotal.textContent = fmt(total);

        if (cash) {
            var difference = paid - total;
            el.sChangeLabel.textContent = difference >= 0 ? 'Kembalian' : 'Kurang';
            el.sChange.textContent = fmt(Math.abs(difference));
            el.sChange.className = difference >= 0 ? 'fw-bold text-success' : 'fw-bold text-danger';
        } else {
            el.sChangeLabel.textContent = 'Kembalian';
            el.sChange.textContent = fmt(0);
            el.sChange.className = 'fw-bold';
        }

        el.submit.disabled = !(cart.length > 0 && (!cash || paid >= total));
        var mobileCount = $('mbar-count');
        var mobileTotal = $('mbar-total');
        if (mobileCount) mobileCount.textContent = cart.length;
        if (mobileTotal) mobileTotal.textContent = fmt(total);
    }

    function addToCart(id) {
        var product = byId[id];
        if (!product || availableStock(product) < 1) return;
        var line = findLine(id);
        if (!line) {
            cart.push({ id: id, qty: 1, serials: '' });
        } else if (line.qty < availableStock(product)) {
            line.qty += 1;
        }
        renderProducts();
        renderCart();
    }

    el.list.addEventListener('click', function (event) {
        var button = event.target.closest('[data-add]');
        if (button) addToCart(toInt(button.getAttribute('data-add')));
    });
    el.search.addEventListener('input', renderProducts);
    el.search.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            var first = filtered()[0];
            if (first) { addToCart(first.id); el.search.select(); }
        }
    });
    el.form.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT' && event.target.id !== 'pos-search') {
            event.preventDefault();
        }
    });

    el.cart.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove]');
        if (!button) return;
        var id = toInt(button.getAttribute('data-remove'));
        cart = cart.filter(function (line) { return line.id !== id; });
        renderProducts();
        renderCart();
    });
    el.cart.addEventListener('input', function (event) {
        var serialInput = event.target.closest('[data-serial]');
        if (serialInput) {
            var serialLine = findLine(toInt(serialInput.getAttribute('data-serial')));
            if (serialLine) serialLine.serials = serialInput.value;
            return;
        }

        var input = event.target.closest('[data-qty]');
        if (!input) return;
        var id = toInt(input.getAttribute('data-qty'));
        var product = byId[id];
        var line = findLine(id);
        line.qty = Math.max(1, Math.min(toInt(input.value) || 1, availableStock(product)));
        var totalCell = el.cart.querySelector('[data-line-total="' + id + '"]');
        if (totalCell) totalCell.textContent = fmt(product.price * line.qty);
        renderProducts();
        recalc();
    });
    el.cart.addEventListener('change', function (event) {
        var input = event.target.closest('[data-qty]');
        if (input) input.value = findLine(toInt(input.getAttribute('data-qty'))).qty;
    });

    el.discount.addEventListener('input', recalc);
    el.discount.addEventListener('change', function () {
        el.discount.value = discountValue();
        recalc();
    });
    el.paid.addEventListener('input', recalc);
    el.method.addEventListener('change', recalc);
    if (el.channel) el.channel.addEventListener('change', recalc);
    if (el.exact) {
        el.exact.addEventListener('click', function () {
            el.paid.value = subtotal() - discountValue();
            recalc();
        });
    }

    el.form.addEventListener('submit', function () {
        setTimeout(function () {
            el.submit.disabled = true;
            el.submit.innerHTML = 'Menyimpan...';
        }, 0);
    });

    var oldRows = cfg.old || [];
    if (!Array.isArray(oldRows)) oldRows = Object.keys(oldRows).map(function (key) { return oldRows[key]; });
    oldRows.forEach(function (row) {
        var id = toInt(row.product_id);
        var product = byId[id];
        if (product && !findLine(id)) {
            cart.push({
                id: id,
                qty: Math.max(1, Math.min(toInt(row.quantity) || 1, availableStock(product))),
                serials: row.serial_numbers || ''
            });
        }
    });

    renderProducts();
    renderCart();
})();