@extends('layouts.admin')

@section('title', 'Pembayaran')

@section('content')
    <div class="page-head">
        <h1>Riwayat Pembayaran</h1>
        <p>Status pembayaran online diperbarui oleh Midtrans. Pembayaran tunai menunggu pembayaran saat sepatu dikembalikan.</p>
    </div>

    <div class="panel">
        <div class="toolbar">
            <span class="toolbar__info">Total: {{ $pembayarans->count() }} pembayaran</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pembayarans as $pembayaran)
                        <tr>
                            <td>#{{ $pembayaran->id_pesanan }}</td>
                            <td>{{ $pembayaran->pesanan->pelanggan->nama ?? 'Tidak ditemukan' }}</td>
                            <td>{{ $pembayaran->tanggal_pembayaran?->format('d-m-Y H:i') }}</td>
                            <td>{{ $pembayaran->metode_pembayaran }}</td>
                            <td>{{ $pembayaran->jumlah_rupiah }}</td>
                            <td>
                                <span class="badge {{ $pembayaran->status_badge }}">{{ $pembayaran->status_label }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table__empty">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
