@extends('layouts.admin')

@section('title', 'Ulasan & Rating')

@section('content')
    <div class="page-head">
        <h1>Ulasan &amp; Rating</h1>
        <p>Daftar tanggapan pelanggan terhadap hasil pengerjaan.</p>
    </div>

    <div class="panel">
        <div class="toolbar">
            <span class="toolbar__info">Total: {{ $ulasans->count() }} ulasan</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Rating</th>
                        <th>Komentar</th>
                        <th>Foto</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ulasans as $ulasan)
                        <tr>
                            <td>#{{ $ulasan->id_pesanan }}</td>
                            <td>{{ $ulasan->pelanggan->nama ?? 'Tidak ditemukan' }}</td>
                            <td>
                                <span class="rating-stars">{{ $ulasan->rating_bintang }}</span>
                                <span class="form-hint">({{ $ulasan->rating }}/5)</span>
                            </td>
                            <td>{{ $ulasan->komentar ?? '-' }}</td>
                            <td>
                                @if ($ulasan->foto_url)
                                    <a href="{{ $ulasan->foto_url }}" target="_blank"
                                       class="btn btn--ghost btn--xs">Lihat</a>
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td>{{ $ulasan->created_at?->format('d-m-Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table__empty">Belum ada ulasan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
