@extends('layout')
@section('title','Daftar')
@section('content')
<div class="auth-card"><div class="auth-intro"><span class="eyebrow">RUANG BELAJAR CPNS</span><h1>Siapkan langkah berikutnya.</h1><p>Bangun kemampuan melalui latihan pilihan, simulasi CAT, dan evaluasi hasil.</p></div><div class="auth-form"><h2>Buat akun peserta</h2><form method="post" action="{{ route('register') }}" class="stack">@csrf<label>Nama lengkap<input name="name" value="{{ old('name') }}" required autocomplete="name"></label><label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label><label>Konfirmasi password<input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="btn primary wide">Daftar</button></form><p>Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p></div></div>
@endsection
