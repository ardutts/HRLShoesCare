@extends('layouts.admin')

@section('title', 'Tambah Voucher')

@section('content')
    <div class="page-head">
        <h1>Tambah Voucher</h1>
        <p>Isi formulir berikut untuk menambahkan voucher promo baru.</p>
    </div>

    <div class="panel">
        <form method="POST" action="{{ route('admin.voucher.store') }}">
            @csrf

            @include('admin.voucher._form')

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan</button>
                <a href="{{ route('admin.voucher.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
