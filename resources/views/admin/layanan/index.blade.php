@extends('layouts.admin')

@section('title', 'Kelola Layanan')

@section('content')
    <div class="page-head">
        <h1>Pengelolaan Data Layanan</h1>
        <p>Halaman untuk mengelola daftar, informasi, dan tarif layanan.</p>
    </div>

    @if (session('status'))
        <div class="alert alert--success">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert--danger">{{ session('error') }}</div>
    @endif

    <div class="panel">
        <div class="toolbar">
            <span class="toolbar__info">Total: {{ $layanans->count() }} layanan</span>
            <a href="{{ route('admin.layanan.create') }}" class="btn btn--primary btn--sm">+ Tambah Layanan Baru</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Layanan</th>
                        <th>Nama Layanan</th>
                        <th>Harga</th>
                        <th>Estimasi Pengerjaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($layanans as $layanan)
                        <tr>
                            <td>{{ $layanan->id_layanan }}</td>
                            <td>{{ $layanan->nama_layanan }}</td>
                            <td>{{ $layanan->harga_rupiah }}</td>
                            <td>{{ $layanan->estimasi_pengerjaan }}</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('admin.layanan.show', $layanan->id_layanan) }}"
                                       class="btn btn--ghost btn--xs">Lihat</a>
                                    <a href="{{ route('admin.layanan.edit', $layanan->id_layanan) }}"
                                       class="btn btn--ghost btn--xs">Edit</a>
                                    <form method="POST"
                                          action="{{ route('admin.layanan.destroy', $layanan->id_layanan) }}"
                                          onsubmit="return confirm('Hapus layanan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table__empty">Belum ada data layanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
