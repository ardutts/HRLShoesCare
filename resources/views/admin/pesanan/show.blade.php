@extends('layouts.admin')

@section('title', 'Kelola Pesanan')

@section('content')
    <div class="page-head">
        <h1>Pesanan #{{ $pesanan->id_pesanan }}</h1>
        <p>Perbarui status pengerjaan untuk setiap item pesanan.</p>
    </div>

    @if (session('status'))
        <div class="alert alert--success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert--danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="panel" style="margin-bottom: 20px;">
        <div class="toolbar">
            <div>
                <h2>Informasi Pesanan</h2>
                <p class="form-hint">Tanggal: {{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}</p>
            </div>
            <div class="actions">
                <span class="badge {{ $pesanan->status_badge }}">{{ $pesanan->status_label }}</span>

                @if (! in_array($pesanan->status_pesanan, ['selesai', 'ditolak'], true))
                    <form method="POST" action="{{ route('admin.pesanan.selesai', $pesanan->id_pesanan) }}"
                          onsubmit="return confirm('Tandai pesanan ini selesai?')">
                        @csrf
                        <button type="submit" class="btn btn--primary btn--sm">Tandai Selesai</button>
                    </form>
                @endif
            </div>
        </div>

        <dl class="detail__meta">
            <div class="detail__meta-row">
                <dt>Pelanggan</dt>
                <dd>{{ $pesanan->pelanggan->nama ?? '-' }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>No. Telepon</dt>
                <dd>{{ $pesanan->pelanggan->no_hp ?? '-' }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Metode Pengantaran</dt>
                <dd>{{ $pesanan->pengantaran_label }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Alamat</dt>
                <dd>{{ $pesanan->alamat ?? '-' }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Total</dt>
                <dd>{{ $pesanan->total_rupiah }}</dd>
            </div>
        </dl>
    </div>

    @foreach ($pesanan->detailPesanan as $detail)
        <div class="panel" style="margin-bottom: 20px;">
            <div class="toolbar">
                <div>
                    <h2>{{ $detail->layanan->nama_layanan ?? 'Layanan tidak ditemukan' }}</h2>
                    <p class="form-hint">
                        Jumlah: {{ $detail->jumlah }} &middot;
                        Subtotal: {{ $detail->subtotal_rupiah }}
                    </p>
                </div>
                <span class="badge {{ $detail->statusTerakhir->status_badge ?? '' }}">
                    {{ $detail->statusTerakhir->status_label ?? 'Belum ada status' }}
                </span>
            </div>

            <form method="POST"
                  action="{{ route('admin.status-pencucian.store', $detail->id_detail_pesanan) }}"
                  class="form-grid" style="margin-top: 14px;">
                @csrf
                <div class="form-field">
                    <label for="status-{{ $detail->id_detail_pesanan }}">Status Pengerjaan</label>
                    <select id="status-{{ $detail->id_detail_pesanan }}" name="status_proses" required>
                        <option value="">-- Pilih tahapan --</option>
                        @foreach ($tahapan as $t)
                            <option value="{{ $t }}" @selected(old('status_proses') === $t)>
                                {{ ucwords(str_replace('_', ' ', $t)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field">
                    <label for="catatan-{{ $detail->id_detail_pesanan }}">Catatan Kondisi (opsional)</label>
                    <input id="catatan-{{ $detail->id_detail_pesanan }}" type="text" name="catatan_kondisi"
                           maxlength="1000" value="{{ old('catatan_kondisi') }}"
                           placeholder="cth: sol sepatu sedikit terkikis sebelum dicuci">
                </div>

                <div class="form-field form-field--full">
                    <button type="submit" class="btn btn--primary btn--sm">Simpan Status</button>
                </div>
            </form>

            @if ($detail->statusPesanan->isNotEmpty())
                <div class="timeline">
                    <h3 class="detail__desc-title">Riwayat Status</h3>
                    <ul class="timeline__list">
                        @foreach ($detail->statusPesanan as $riwayat)
                            <li class="timeline__item">
                                <span class="badge {{ $riwayat->status_badge }}">{{ $riwayat->status_label }}</span>
                                <span class="timeline__time">{{ $riwayat->created_at?->format('d-m-Y H:i') }}</span>
                                @if ($riwayat->catatan_kondisi)
                                    <span class="timeline__note">{{ $riwayat->catatan_kondisi }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endforeach

    <a href="{{ route('admin.pesanan.index') }}" class="btn btn--ghost">Kembali</a>
@endsection
