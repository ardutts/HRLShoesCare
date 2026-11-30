@extends('layouts.admin')

@section('title', 'Tambah Layanan')

@section('content')
    <div class="page-head">
        <h1>Tambah Layanan</h1>
        <p>Isi formulir berikut untuk menambahkan layanan baru.</p>
    </div>

    <div class="panel">
        <form method="POST" action="{{ route('admin.layanan.store') }}" enctype="multipart/form-data">
            @csrf

            @include('admin.layanan._form')

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan</button>
                <a href="{{ route('admin.layanan.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
