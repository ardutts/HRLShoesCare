@extends('layouts.admin')

@section('title', 'Kelola Pesanan')

@section('content')
    <div class="page-head">
        <h1>Pengelolaan Data Pesanan</h1>
        <p>Daftar pesanan yang masuk beserta status pesanannya.</p>
    </div>

    @if (session('status'))
        <div class="alert alert--success">{{ session('status') }}</div>
    @endif

    <div class="panel">
        <div class="toolbar">
            <span class="toolbar__info">Total: {{ $pesanans->count() }} pesanan</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Jumlah Item</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pesanans as $pesanan)
                        <tr>
                            <td>#{{ $pesanan->id_pesanan }}</td>
                            <td>{{ $pesanan->pelanggan->nama ?? 'Tidak ditemukan' }}</td>
                            <td>{{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</td>
                            <td>{{ $pesanan->detail_pesanan_count }}</td>
                            <td>{{ $pesanan->total_rupiah }}</td>
                            <td>
                                <span class="badge {{ $pesanan->status_badge }}">{{ $pesanan->status_label }}</span>
                            </td>
                            <td>
                                <a href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}"
                                   class="btn btn--primary btn--xs">Kelola</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table__empty">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
