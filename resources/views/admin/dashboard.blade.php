@extends('layouts.admin')

@section('title', 'Dashboard Admin/Owner')

@section('content')
    <div class="page-head">
        <h1>Dashboard Admin/Owner</h1>
        <p>Ringkasan operasional HRLShoesCare.</p>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <p class="stat-card__label">Total Transaksi</p>
            <p class="stat-card__value">{{ $totalTransaksi }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Estimasi Pendapatan Bulanan</p>
            <p class="stat-card__value">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Antrean Verifikasi Pembayaran</p>
            <p class="stat-card__value">{{ $antreanVerifikasi }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Total Customer</p>
            <p class="stat-card__value">{{ $totalCustomer }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Total Layanan</p>
            <p class="stat-card__value">{{ $totalLayanan }}</p>
        </div>
    </div>

    <div class="panel" style="margin-top: 20px;">
        <h2>Transaksi Terbaru</h2>

        @if ($transaksiTerbaru->isEmpty())
            <p class="detail__note">Belum ada data transaksi.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksiTerbaru as $pesanan)
                            <tr>
                                <td>#{{ $pesanan->id_pesanan }}</td>
                                <td>{{ $pesanan->pelanggan->nama ?? 'Tidak ditemukan' }}</td>
                                <td>{{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</td>
                                <td>{{ $pesanan->total_rupiah }}</td>
                                <td>
                                    <span class="badge {{ $pesanan->status_badge }}">{{ $pesanan->status_label }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="form-actions">
            <a href="{{ route('admin.laporan.index') }}" class="btn btn--ghost">Lihat Laporan Transaksi</a>
        </div>
    </div>
@endsection
