@extends('layouts.admin')

@section('title', 'Ubah Voucher')

@section('content')
    <div class="page-head">
        <h1>Ubah Voucher</h1>
        <p>Perbarui data voucher <strong>{{ $voucher->kode_promo }}</strong>.</p>
    </div>

    <div class="panel">
        <form method="POST" action="{{ route('admin.voucher.update', $voucher->id_voucher) }}">
            @csrf
            @method('PUT')

            @include('admin.voucher._form', ['voucher' => $voucher])

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan</button>
                <a href="{{ route('admin.voucher.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
