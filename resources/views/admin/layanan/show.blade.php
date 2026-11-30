@extends('layouts.admin')

@section('title', 'Detail Layanan')

@section('content')
    <div class="page-head">
        <h1>Detail Layanan</h1>
        <p>Rincian data layanan HRLShoesCare.</p>
    </div>

    <div class="panel">
        <div class="detail admin-detail">
            <div class="detail__media">
                @if ($layanan->image_url)
                    <img src="{{ $layanan->image_url }}"
                         alt="Gambar layanan {{ $layanan->nama_layanan }}"
                         class="detail__img">
                @else
                    <div class="detail__img detail__img--placeholder" aria-hidden="true"></div>
                @endif
            </div>

            <div class="detail__info">
                <h2 class="detail__title">{{ $layanan->nama_layanan }}</h2>

                <p class="detail__price {{ (float) $layanan->harga <= 0 ? 'is-muted' : '' }}">
                    {{ $layanan->harga_rupiah }}
                </p>

                <dl class="detail__meta">
                    <div class="detail__meta-row">
                        <dt>ID Layanan</dt>
                        <dd>{{ $layanan->id_layanan }}</dd>
                    </div>
                    <div class="detail__meta-row">
                        <dt>Estimasi Pengerjaan</dt>
                        <dd>{{ $layanan->estimasi_pengerjaan }}</dd>
                    </div>
                </dl>

                <div class="detail__desc">
                    <h3 class="detail__desc-title">Deskripsi</h3>
                    <p>{{ $layanan->deskripsi }}</p>
                </div>

                <div class="detail__actions">
                    <a href="{{ route('admin.layanan.edit', $layanan->id_layanan) }}" class="btn btn--primary">Edit</a>

                    <a href="{{ route('admin.layanan.index') }}" class="btn btn--ghost">Kembali</a>
                </div>
            </div>
        </div>
    </div>
@endsection
