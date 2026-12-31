@extends('account.auth.layout')

@section('title', 'Lupa Kata Sandi — Pusat Akun YOTA')

@section('content')
    <span class="badge">Pemulihan Akun</span>
    <h1>Atur Ulang Kata Sandi</h1>
    <p class="desc">Masukkan alamat email yang terdaftar di Pusat Akun YOTA. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>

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

    <form method="POST" action="{{ route('password.email') }}" class="stack">
        @csrf
        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com">
        </div>

        <button type="submit" class="btn-primary">Kirim Tautan Atur Ulang</button>
    </form>

    <div class="footer-note">
        Ingat kata sandi Anda?
        <a href="{{ route('login') }}" class="link">Kembali ke halaman masuk</a>
    </div>
@endsection
