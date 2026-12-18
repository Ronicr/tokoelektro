/* ElektroStok - form pembelian / barang masuk (baris item dinamis). */
(function () {
    'use strict';

    var cfg = window.PURCHASE_CONFIG || {};
    var products = cfg.products || [];
    var body = document.getElementById('purchase-rows');
    if (!body) { return; }

    var form = document.getElementById('purchase-form');
    var totalEl = document.getElementById('purchase-total');
    var addBtn = document.getElementById('btn-add-row');
    var submit = document.getElementById('purchase-submit');
    var seq = 0;

    function toInt(v) { return parseInt(v, 10) || 0; }
    function fmt(n) { return 'Rp ' + String(Math.round(Number(n) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function costOf(id) {
        for (var i = 0; i < products.length; i++) { if (String(products[i].id) === String(id)) { return products[i].cost; } }
        return 0;
    }
    function optionsHtml(selectedId) {
        return '<option value="">-- Pilih produk --</option>' + products.map(function (p) {
            return '<option value="' + p.id + '"' + (String(p.id) === String(selectedId) ? ' selected' : '') + '>' +
                esc(p.sku + ' - ' + p.name + ' (stok ' + p.stock + ')') + '</option>';
        }).join('');
    }

    function addRow(item) {
        var i = seq++;
        var tr = document.createElement('tr');
        tr.setAttribute('data-row', String(i));
        var qty = item && item.quantity ? toInt(item.quantity) : 1;
        var price = item && item.purchase_price !== undefined && item.purchase_price !== null && item.purchase_price !== ''
            ? toInt(item.purchase_price) : (item && item.product_id ? costOf(item.product_id) : '');
        if (item && item.purchase_price !== undefined && item.purchase_price !== '') { tr.setAttribute('data-touched', '1'); }
        tr.innerHTML =
            '<td><select class="form-select form-select-sm" name="items[' + i + '][product_id]" data-product>' +
            optionsHtml(item && item.product_id) + '</select></td>' +
            '<td style="width:110px"><input type="number" min="1" class="form-control form-control-sm text-center" name="items[' + i + '][quantity]" value="' + qty + '" data-qty></td>' +
            '<td style="width:170px"><input type="number" min="0" class="form-control form-control-sm text-end" name="items[' + i + '][purchase_price]" value="' + price + '" data-price></td>' +
            '<td class="text-end fw-semibold text-nowrap" style="width:150px" data-subtotal>Rp 0</td>' +
            '<td style="width:44px" class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Hapus baris"><i class="bi bi-trash"></i></button></td>';
        body.appendChild(tr);
        recalc();
    }

    function recalc() {
        var total = 0;
        var rows = body.querySelectorAll('tr[data-row]');
        rows.forEach(function (tr) {
            var sub = toInt(tr.querySelector('[data-qty]').value) * toInt(tr.querySelector('[data-price]').value);
            tr.querySelector('[data-subtotal]').textContent = fmt(sub);
            total += sub;
        });
        totalEl.textContent = fmt(total);
        submit.disabled = rows.length === 0;
    }

    body.addEventListener('input', function (e) {
        if (e.target.matches('[data-price]')) { e.target.closest('tr').setAttribute('data-touched', '1'); }
        recalc();
    });
    body.addEventListener('change', function (e) {
        if (!e.target.matches('[data-product]')) { return; }
        var tr = e.target.closest('tr');
        var priceInput = tr.querySelector('[data-price]');
        // Isi harga beli default dari harga beli produk, kecuali pengguna sudah mengetik sendiri
        if (!tr.hasAttribute('data-touched') || priceInput.value === '') {
            priceInput.value = e.target.value ? costOf(e.target.value) : '';
        }
        recalc();
    });
    body.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (btn) { btn.closest('tr').remove(); recalc(); }
    });
    addBtn.addEventListener('click', function () { addRow(); });

    // Enter tidak boleh mengirim form secara tidak sengaja
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); }
    });
    // Cegah pengiriman ganda
    form.addEventListener('submit', function () {
        setTimeout(function () { submit.disabled = true; submit.innerHTML = 'Menyimpan...'; }, 0);
    });

    var oldRows = cfg.old || [];
    if (!Array.isArray(oldRows)) { oldRows = Object.keys(oldRows).map(function (k) { return oldRows[k]; }); }
    if (oldRows.length) { oldRows.forEach(addRow); } else { addRow(); }
})();
