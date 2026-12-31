@extends('account.auth.layout')

@section('title', 'Buat Kata Sandi Baru — Pusat Akun YOTA')

@section('content')
    <span class="badge">Atur Ulang Kata Sandi</span>
    <h1>Buat Kata Sandi Baru</h1>
    <p class="desc">Silakan buat kata sandi baru minimal 8 karakter untuk akun Pusat Akun YOTA Anda.</p>

    @if ($errors->any())
        <div class="alert alert-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required placeholder="nama@email.com">
        </div>

        <div class="field">
            <label for="password">Kata Sandi Baru</label>
            <input id="password" type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter">
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru">
        </div>

        <button type="submit" class="btn-primary">Simpan Kata Sandi Baru</button>
    </form>
@endsection
