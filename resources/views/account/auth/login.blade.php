@extends('account.auth.layout')

@section('title', 'Masuk — Pusat Akun YOTA')

@section('content')
    <span class="badge">Masuk Ekosistem</span>
    <h1>Masuk ke Pusat Akun YOTA</h1>
    <p class="desc">Gunakan satu akun YOTA ID untuk mengakses YOTA Hub, YOTA EDU, YOTA OS, dan layanan terhubung lainnya.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div style="margin-top: 18px;">
        <a href="{{ route('sso.google.redirect') }}" class="btn-google">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            <span>Lanjutkan dengan Google</span>
        </a>
    </div>

    <div class="divider-text">atau masuk dengan email</div>

    <form method="POST" action="{{ route('login.attempt') }}" class="stack">
        @csrf
        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com">
        </div>

        <div class="field">
            <label for="password">
                <span>Kata Sandi</span>
                <a href="{{ route('password.request') }}" class="link" style="font-size: 11.5px;">Lupa kata sandi?</a>
            </label>
            <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi">
        </div>

        <div class="row-between">
            <label class="checkbox-label">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi saya</span>
            </label>
        </div>

        <button type="submit" class="btn-primary">Masuk</button>
    </form>

    <div class="footer-note">
        Belum punya akun YOTA?
        <a href="{{ route('register') }}" class="link">Buat akun baru</a>
    </div>
@endsection
