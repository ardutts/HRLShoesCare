<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota Pesanan #{{ $pesanan->id_pesanan }} &middot; HRLShoesCare</title>
    <link rel="stylesheet" href="{{ asset('css/hrls.css') }}">
</head>
<body class="nota-body">
    <div class="nota">
        <div class="nota__head">
            <div>
                <h1 class="nota__brand">HRLShoesCare</h1>
                <p class="form-hint">Nota Pesanan Layanan Cuci Sepatu</p>
            </div>
            <div class="nota__meta">
                <p><strong>No. Pesanan:</strong> #{{ $pesanan->id_pesanan }}</p>
                <p><strong>Tanggal:</strong> {{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</p>
                <p><strong>Status:</strong> {{ $pesanan->status_label }}</p>
            </div>
        </div>

        <div class="nota__customer">
            <p><strong>Nama:</strong> {{ $pesanan->pelanggan->nama ?? '-' }}</p>
            <p><strong>No. Telepon:</strong> {{ $pesanan->pelanggan->no_hp ?? '-' }}</p>
            <p><strong>Alamat:</strong> {{ $pesanan->alamat ?? '-' }}</p>
            <p><strong>Metode Pengantaran:</strong> {{ $pesanan->pengantaran_label }}</p>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Layanan</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan->detailPesanan as $detail)
                        <tr>
                            <td>{{ $detail->layanan->nama_layanan ?? 'Layanan tidak ditemukan' }}</td>
                            <td>{{ $detail->jumlah }}</td>
                            <td>{{ $detail->harga_rupiah }}</td>
                            <td>{{ $detail->subtotal_rupiah }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($pesanan->voucher)
            <div class="detail__meta" style="margin-top: 16px;">
                <div class="detail__meta-row">
                    <dt>Voucher</dt>
                    <dd>{{ $pesanan->voucher->kode_promo }} ({{ $pesanan->voucher->diskon_label }})</dd>
                </div>
                <div class="detail__meta-row">
                    <dt>Potongan Voucher</dt>
                    <dd>- {{ $pesanan->diskon_rupiah }}</dd>
                </div>
            </div>
        @endif

        <div class="summary">
            <span>Total</span>
            <strong>{{ $pesanan->total_rupiah }}</strong>
        </div>

        <div class="nota__actions">
            <button type="button" class="btn btn--primary" onclick="window.print()">Cetak / Simpan PDF</button>
            <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}" class="btn btn--ghost">Kembali</a>
        </div>

        <p class="form-hint nota__foot">Nota ini dihasilkan otomatis oleh sistem HRLShoesCare.</p>
    </div>
</body>
</html>
