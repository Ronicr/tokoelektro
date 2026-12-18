/*
 * Grafik sederhana berbasis SVG (tanpa library, tanpa internet):
 *   data-chart="vbar"  -> batang vertikal (mis. omzet per hari)
 *   data-chart="hbar"  -> batang horizontal (mis. produk terlaris)
 * Pemakaian:
 *   <div class="chart" data-chart="vbar" data-source="chart-omzet"></div>
 *   <script type="application/json" id="chart-omzet">{"labels":["01/12","02/12"],"values":[150000,0],"format":"rupiah"}</script>
 * format: "rupiah" (awalan "Rp") atau "number".
 */
(function () {
    'use strict';

    var SVGNS = 'http://www.w3.org/2000/svg';
    var nf = new Intl.NumberFormat('id-ID');

    function svg(name, attrs, text) {
        var node = document.createElementNS(SVGNS, name);
        Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, String(attrs[key])); });
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function full(value, format) {
        return (format === 'rupiah' ? 'Rp ' : '') + nf.format(value);
    }

    // 1.250.000 -> "1,3 jt"; 2.500.000.000 -> "2,5 M"
    function compact(value, format) {
        var prefix = format === 'rupiah' ? 'Rp ' : '';
        var units = [[1e9, ' M'], [1e6, ' jt'], [1e3, ' rb']];
        for (var i = 0; i < units.length; i++) {
            if (Math.abs(value) >= units[i][0]) {
                var scaled = Math.round(value / units[i][0] * 10) / 10;
                return prefix + String(scaled).replace('.', ',') + units[i][1];
            }
        }
        return prefix + nf.format(value);
    }

    // Pembulatan ke atas ke angka "bagus" (1, 2, 5, 10 x 10^n) untuk batas sumbu Y
    function niceMax(value) {
        if (value <= 0) { return 1; }
        var power = Math.pow(10, Math.floor(Math.log10(value)));
        var fraction = value / power;
        var nice = fraction <= 1 ? 1 : (fraction <= 2 ? 2 : (fraction <= 5 ? 5 : 10));
        return nice * power;
    }

    function truncate(text, max) {
        return text.length > max ? text.slice(0, max - 1) + '\u2026' : text;
    }

    function drawVBar(box, data) {
        var W = 640, H = 260, L = 76, R = 12, T = 14, B = 34;
        var plotW = W - L - R, plotH = H - T - B;
        var max = niceMax(Math.max.apply(null, data.values));
        var root = svg('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': data.title || 'Grafik batang' });

        for (var t = 0; t <= 4; t++) {
            var y = T + plotH - (plotH * t / 4);
            root.appendChild(svg('line', { x1: L, x2: W - R, y1: y, y2: y, 'class': 'chart-grid' }));
            root.appendChild(svg('text', { x: L - 8, y: y + 4, 'text-anchor': 'end', 'class': 'chart-axis' }, compact(max * t / 4, data.format)));
        }

        var n = data.values.length;
        var slot = plotW / n;
        var barWidth = Math.min(38, slot * 0.64);
        var labelStep = n > 16 ? Math.ceil(n / 12) : 1;

        data.values.forEach(function (value, i) {
            var height = value / max * plotH;
            var x = L + slot * i + (slot - barWidth) / 2;
            var rect = svg('rect', {
                x: x, y: T + plotH - height, width: barWidth, height: value > 0 ? Math.max(height, 1) : 0, rx: 3, 'class': 'chart-bar'
            });
            rect.appendChild(svg('title', {}, (data.labels[i] || '') + ': ' + full(value, data.format)));
            root.appendChild(rect);

            if (i % labelStep === 0) {
                root.appendChild(svg('text', { x: x + barWidth / 2, y: H - 12, 'text-anchor': 'middle', 'class': 'chart-axis' }, data.labels[i] || ''));
            }
        });

        box.appendChild(root);
    }

    function drawHBar(box, data) {
        var rowHeight = 34, L = 228, R = 90, T = 8, W = 640;
        var n = data.values.length;
        var H = T * 2 + rowHeight * n;
        var plotW = W - L - R;
        var max = Math.max.apply(null, data.values);
        var root = svg('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': data.title || 'Grafik batang' });

        data.values.forEach(function (value, i) {
            var y = T + rowHeight * i;
            var width = value > 0 ? Math.max(value / max * plotW, 2) : 0;
            var label = svg('text', { x: L - 8, y: y + rowHeight / 2 + 4, 'text-anchor': 'end', 'class': 'chart-label' }, truncate(data.labels[i] || '', 30));
            label.appendChild(svg('title', {}, data.labels[i] || ''));
            root.appendChild(label);

            var rect = svg('rect', { x: L, y: y + 6, width: width, height: rowHeight - 12, rx: 3, 'class': 'chart-bar' });
            rect.appendChild(svg('title', {}, (data.labels[i] || '') + ': ' + full(value, data.format)));
            root.appendChild(rect);

            root.appendChild(svg('text', { x: L + width + 6, y: y + rowHeight / 2 + 4, 'class': 'chart-value' }, data.format === 'rupiah' ? compact(value, 'rupiah') : nf.format(value)));
        });

        box.appendChild(root);
    }

    function showEmpty(box) {
        var message = document.createElement('div');
        message.className = 'chart-empty';
        message.textContent = 'Belum ada data untuk ditampilkan.';
        box.appendChild(message);
    }

    document.querySelectorAll('[data-chart]').forEach(function (box) {
        var source = document.getElementById(box.getAttribute('data-source'));
        if (!source) { return; }

        var data;
        try { data = JSON.parse(source.textContent); } catch (e) { return; }

        data.values = (data.values || []).map(Number);
        data.labels = (data.labels || []).map(String);
        box.innerHTML = '';

        if (data.values.length === 0 || Math.max.apply(null, data.values) <= 0) {
            showEmpty(box);
            return;
        }

        if (box.getAttribute('data-chart') === 'hbar') { drawHBar(box, data); } else { drawVBar(box, data); }
    });
})();
