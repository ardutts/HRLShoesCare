@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <h1 class="auth-title">Masuk</h1>
    <p class="auth-subtitle">Masukkan email dan kata sandi</p>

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

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   placeholder="Masukan alamat email" required autofocus>
        </div>

        <div class="form-field">
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Masukan password" required>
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

        <button type="submit" class="btn btn--primary btn--block">Masuk</button>
    </form>

    <p class="auth-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar disini</a></p>
@endsection
