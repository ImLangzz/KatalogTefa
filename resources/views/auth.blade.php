@extends('layouts.app')

@section('title', $mode === 'login' ? 'Masuk' : 'Daftar')

@section('content')
    <section class="auth-wrap">
        <div class="auth-card">
            <div class="auth-brand"><span class="brand-mark">T</span><span>Katalog <b>TEFA</b></span></div>
            <span class="eyebrow">{{ $mode === 'login' ? 'SENANG BERTEMU KEMBALI' : 'MULAI BERKARYA BERSAMA' }}</span>
            <h1>{{ $mode === 'login' ? 'Masuk ke akunmu' : 'Buat akun TEFA' }}</h1>
            <p class="muted">{{ $mode === 'login' ? 'Kelola katalog dan promosikan produk TEFA-mu.' : 'Daftar sebagai pengunjung, lalu ajukan lisensi untuk mulai berjualan.' }}</p>
            <form method="POST" action="{{ route($mode === 'login' ? 'login.store' : 'register.store') }}" class="form-stack">
                @csrf
                @if ($mode === 'register')
                    <label>Nama lengkap<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120" placeholder="Nama Anda"></label>
                @endif
                <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required placeholder="nama@email.com"></label>
                <label>Kata sandi
                    <span class="password-field">
                        <input id="auth-password" type="password" name="password" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" required minlength="{{ $mode === 'register' ? 8 : 1 }}" placeholder="••••••••">
                        <button class="password-toggle" type="button" aria-controls="auth-password" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle>Tampilkan</button>
                    </span>
                </label>
                @if ($mode === 'register')
                    <label>Ulangi kata sandi
                        <span class="password-field">
                            <input id="auth-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" placeholder="••••••••">
                            <button class="password-toggle" type="button" aria-controls="auth-password-confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle>Tampilkan</button>
                        </span>
                    </label>
                @else
                    <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                @endif
                <button class="button button-full" type="submit">{{ $mode === 'login' ? 'Masuk' : 'Daftar sekarang' }} <span>→</span></button>
            </form>
            <div class="auth-switch">{{ $mode === 'login' ? 'Belum punya akun?' : 'Sudah punya akun?' }} <a href="{{ route($mode === 'login' ? 'register' : 'login') }}">{{ $mode === 'login' ? 'Daftar sekarang' : 'Masuk di sini' }}</a></div>
        </div>
    </section>
@endsection
