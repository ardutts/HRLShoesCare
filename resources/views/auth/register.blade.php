@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('content')
    <h1 class="auth-title">Daftar Akun</h1>
    <p class="auth-subtitle">Lengkapi data diri untuk membuat akun Customer.</p>

    @if ($errors->any())
        <div class="alert alert--danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf
        <div class="form-field">
            <label for="nama">Nama Lengkap</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama') }}"
                   placeholder="Masukan nama lengkap" required autofocus>
        </div>

        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   placeholder="Masukan alamat email" required>
        </div>

        <div class="form-field">
            <label for="no_hp">Nomor Telepon / WhatsApp</label>
            <input id="no_hp" type="text" name="no_hp" value="{{ old('no_hp') }}"
                   placeholder="Masukan nomor telepon/WhatsApp">
        </div>

        <div class="form-field">
            <label for="password">Kata Sandi</label>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Minimal 8 karakter" required>
                <button type="button" class="password-toggle" data-toggle-password
                        aria-pressed="false" aria-label="Tampilkan password">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path class="eye-open" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle class="eye-open" cx="12" cy="12" r="3"></circle>
                        <path class="eye-closed" d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line class="eye-closed" x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>
        </div>

        <div class="form-field">
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <div class="password-field">
                <input id="password_confirmation" type="password" name="password_confirmation"
                       placeholder="Ulangi kata sandi" required>
                <button type="button" class="password-toggle" data-toggle-password
                        aria-pressed="false" aria-label="Tampilkan password">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path class="eye-open" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle class="eye-open" cx="12" cy="12" r="3"></circle>
                        <path class="eye-closed" d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line class="eye-closed" x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn--primary btn--block">Daftar</button>
    </form>

    <p class="auth-foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk disini</a></p>
@endsection
