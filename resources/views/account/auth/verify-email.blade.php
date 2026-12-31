@extends('account.auth.layout')

@section('title', 'Verifikasi Email — Pusat Akun YOTA')

@section('content')
    <span class="badge">Verifikasi Email</span>
    <h1>Periksa Kotak Masuk Email Anda</h1>
    <p class="desc">
        Kami telah mengirimkan tautan verifikasi ke <strong>{{ $user->email }}</strong>.
        Klik tautan di email tersebut untuk mengaktifkan akun YOTA ID Anda ({{ $user->yota_id }}).
    </p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="stack">
        @csrf
        <button type="submit" class="btn-primary">Kirim Ulang Email Verifikasi</button>
    </form>

    <form method="POST" action="{{ route('account.logout') }}" style="margin-top: 10px;">
        @csrf
        <button type="submit" class="btn-ghost">Ganti Akun / Kembali ke Halaman Masuk</button>
    </form>
@endsection
