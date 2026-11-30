@extends('layouts.admin')

@section('title', 'Detail Voucher')

@section('content')
    <div class="page-head">
        <h1>Detail Voucher</h1>
        <p>Rincian data voucher promo HRLShoesCare.</p>
    </div>

    <div class="panel">
        <div class="toolbar">
            <h2>{{ $voucher->kode_promo }}</h2>
            @if ($voucher->berlaku())
                <span class="badge badge--success">Berlaku</span>
            @else
                <span class="badge">Tidak Berlaku</span>
            @endif
        </div>

        <dl class="detail__meta">
            <div class="detail__meta-row">
                <dt>ID Voucher</dt>
                <dd>{{ $voucher->id_voucher }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Tipe Diskon</dt>
                <dd>{{ ucfirst($voucher->tipe_diskon) }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Besaran Diskon</dt>
                <dd>{{ $voucher->diskon_label }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Minimal Transaksi</dt>
                <dd>{{ $voucher->min_transaksi_rupiah }}</dd>
            </div>
            <div class="detail__meta-row">
                <dt>Masa Berlaku</dt>
                <dd>{{ $voucher->periode_label }}</dd>
            </div>
        </dl>

        <div class="form-actions">
            <a href="{{ route('admin.voucher.edit', $voucher->id_voucher) }}" class="btn btn--primary">Edit</a>
            <a href="{{ route('admin.voucher.index') }}" class="btn btn--ghost">Kembali</a>
        </div>
    </div>
@endsection
