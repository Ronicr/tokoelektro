<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/invoice.css') }}">
</head>
<body>
    <div class="text-center mt-3 no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <div class="invoice">
        @if ($sale->is_cancelled)
            <div class="stamp">DIBATALKAN</div>
        @endif

        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <div class="store-name">{{ config('store.name') }}</div>
                <div class="muted">{{ config('store.address') }}</div>
                <div class="muted">Telp. {{ config('store.phone') }}</div>
            </div>
            <div class="text-end">
                <h1>INVOICE</h1>
                <div class="fw-semibold">{{ $sale->invoice_no }}</div>
                <div class="muted">Tanggal transaksi: {{ $sale->sale_date->format('d/m/Y H:i') }} WIB</div>
                <div class="muted">Status: <strong>{{ $sale->status_label }}</strong></div>
                <div class="muted">Kanal: {{ $sale->channel === 'ONLINE' ? 'Pesanan Online' : 'POS / Toko Fisik' }}</div>
                @if($sale->payment_verified_at)<div class="muted">Dikonfirmasi Kasir: {{ $sale->payment_verified_at->format('d/m/Y H:i') }} WIB</div>@endif
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-6">
                <div class="muted small">Pelanggan</div>
                <div class="fw-semibold">{{ $sale->customer?->name ?? 'Pembeli Umum' }}</div>
                @if ($sale->customer?->phone)<div class="muted small">{{ $sale->customer->phone }}</div>@endif
            </div>
            <div class="col-6 text-end">
                <div class="muted small">Kasir</div>
                <div class="fw-semibold">{{ $sale->cashier->name }}</div>
                <div class="muted small">Pembayaran: {{ $sale->payment_label }}</div>
            </div>
        </div>

        <table class="table items mb-3">
            <thead>
                <tr><th style="width:36px">No</th><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $item->product->name }}
                            <div class="muted small">{{ $item->product->sku }}</div>
                            @if($item->serials->isNotEmpty())
                                <div class="muted small">IMEI/Serial: {{ $item->serials->pluck('serial_number')->join(', ') }}</div>
                            @endif
                        </td>
                        <td class="text-end">@rupiah($item->price)</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">@rupiah($item->subtotal)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="d-flex justify-content-end">
            <table class="totals" style="min-width:300px">
                <tr><td>Subtotal</td><td class="text-end">@rupiah($sale->subtotal)</td></tr>
                <tr><td>Diskon</td><td class="text-end">- @rupiah($sale->discount)</td></tr>
                <tr class="grand"><td>TOTAL</td><td class="text-end">@rupiah($sale->total)</td></tr>
                <tr><td>Dibayar</td><td class="text-end">@rupiah($sale->paid_amount)</td></tr>
                <tr><td>Kembalian</td><td class="text-end">@rupiah($sale->change_amount)</td></tr>
            </table>
        </div>

        @if ($sale->notes)
            <div class="mt-3 small"><span class="muted">Catatan:</span> {{ $sale->notes }}</div>
        @endif

        <hr class="mt-4">
        <div class="text-center muted small">
            Terima kasih telah berbelanja di {{ config('store.name') }}.<br>
            Simpan invoice ini sebagai bukti pembelian dan klaim garansi.
        </div>
    </div>
</body>
</html>
