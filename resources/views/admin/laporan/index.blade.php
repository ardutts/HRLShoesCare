@extends('layouts.admin')

@section('title', 'Laporan Transaksi')

@section('content')
    <div class="page-head">
        <h1>Laporan Transaksi</h1>
        <p>Rekapitulasi pesanan dan pendapatan HRLShoesCare berdasarkan periode.</p>
    </div>

    <div class="panel" style="margin-bottom: 20px;">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="form-grid">
            <div class="form-field">
                <label for="dari">Dari Tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $dari }}">
            </div>

            <div class="form-field">
                <label for="sampai">Sampai Tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $sampai }}">
            </div>

            <div class="form-field form-field--full">
                <div class="actions">
                    <button type="submit" class="btn btn--primary btn--sm">Terapkan Filter</button>
                    <a href="{{ route('admin.laporan.index') }}" class="btn btn--ghost btn--sm">Reset</a>
                    <button type="button" class="btn btn--ghost btn--sm" onclick="window.print()">
                        Cetak / Simpan PDF
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="stat-grid" style="margin-bottom: 20px;">
        <div class="stat-card">
            <p class="stat-card__label">Total Transaksi</p>
            <p class="stat-card__value">{{ $totalTransaksi }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Total Pendapatan (terverifikasi)</p>
            <p class="stat-card__value">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-card__label">Periode Laporan</p>
            <p class="stat-card__value is-empty">
                {{ \Illuminate\Support\Carbon::parse($dari)->format('d-m-Y') }}
                s/d
                {{ \Illuminate\Support\Carbon::parse($sampai)->format('d-m-Y') }}
            </p>
        </div>
    </div>

    <div class="panel" style="margin-bottom: 20px;">
        <h2>Jumlah Pesanan per Status</h2>

        @if ($perStatus->isEmpty())
            <p class="form-hint">Belum ada pesanan pada periode ini.</p>
        @else
            <ul class="laporan-list">
                @foreach ($perStatus as $status => $jumlah)
                    <li>
                        <span>{{ $labelStatus[$status] ?? ucwords(str_replace('_', ' ', $status)) }}</span>
                        <strong>{{ $jumlah }}</strong>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="panel" style="margin-bottom: 20px;">
        <h2>Layanan Terpopuler</h2>

        @if ($layananTerpopuler->isEmpty())
            <p class="form-hint">Belum ada data layanan pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Total Item</th>
                            <th>Total Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($layananTerpopuler as $row)
                            <tr>
                                <td>{{ $row->nama_layanan }}</td>
                                <td>{{ $row->total_jumlah }}</td>
                                <td>Rp {{ number_format((float) $row->total_subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="panel">
        <h2>Rincian Transaksi</h2>

        @if ($transaksi->isEmpty())
            <p class="form-hint">Belum ada transaksi pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi as $pesanan)
                            <tr>
                                <td>#{{ $pesanan->id_pesanan }}</td>
                                <td>{{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</td>
                                <td>{{ $pesanan->pelanggan->nama ?? 'Tidak ditemukan' }}</td>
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
    </div>
@endsection
