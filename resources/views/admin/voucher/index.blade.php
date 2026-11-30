@extends('layouts.admin')

@section('title', 'Kelola Voucher')

@section('content')
    <div class="page-head">
        <h1>Pengelolaan Voucher Promo</h1>
        <p>Kelola kode promo, besaran diskon, syarat minimal transaksi, dan masa berlaku voucher.</p>
    </div>

    @if (session('status'))
        <div class="alert alert--success">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert--danger">{{ session('error') }}</div>
    @endif

    <div class="panel">
        <div class="toolbar">
            <span class="toolbar__info">Total: {{ $vouchers->count() }} voucher</span>
            <a href="{{ route('admin.voucher.create') }}" class="btn btn--primary btn--sm">+ Tambah Voucher Baru</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Promo</th>
                        <th>Tipe</th>
                        <th>Besaran Diskon</th>
                        <th>Min. Transaksi</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vouchers as $voucher)
                        <tr>
                            <td>{{ $voucher->kode_promo }}</td>
                            <td>{{ ucfirst($voucher->tipe_diskon) }}</td>
                            <td>{{ $voucher->diskon_label }}</td>
                            <td>{{ $voucher->min_transaksi_rupiah }}</td>
                            <td>{{ $voucher->periode_label }}</td>
                            <td>
                                @if ($voucher->berlaku())
                                    <span class="badge badge--success">Berlaku</span>
                                @else
                                    <span class="badge">Tidak Berlaku</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('admin.voucher.show', $voucher->id_voucher) }}"
                                       class="btn btn--ghost btn--xs">Lihat</a>
                                    <a href="{{ route('admin.voucher.edit', $voucher->id_voucher) }}"
                                       class="btn btn--ghost btn--xs">Edit</a>
                                    <form method="POST"
                                          action="{{ route('admin.voucher.destroy', $voucher->id_voucher) }}"
                                          onsubmit="return confirm('Hapus voucher ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table__empty">Belum ada data voucher.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
