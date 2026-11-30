@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    <section class="section">
        <div class="container">
            <div class="page-head">
                <h1>RIwayat Pesanan</h1>
                <p>Daftar seluruh riwayat pesanan anda.</p>
            </div>

            @if (session('status'))
                <div class="alert alert--success">{{ session('status') }}</div>
            @endif

            <div class="panel">
                <div class="toolbar">
                    <span class="toolbar__info">Total: {{ $pesanans->count() }} pesanan</span>
                    <a href="{{ route('layanan.index') }}" class="btn btn--primary btn--sm">Pesan Layanan Baru</a>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pesanans as $pesanan)
                                <tr>
                                    <td>#{{ $pesanan->id_pesanan }}</td>
                                    <td>{{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</td>
                                    <td>{{ $pesanan->total_rupiah }}</td>
                                    <td>
                                        <span class="badge {{ $pesanan->status_badge }}">{{ $pesanan->status_label }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}"
                                           class="btn btn--ghost btn--xs">Detail Pesanan</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="table__empty">Belum ada pesanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
