@extends('layout')
@section('title','Profil')
@section('content')
<h1>Profil saya</h1><p class="muted">Kelola nama dan keamanan akun.</p><section class="panel narrow"><form method="post" class="stack">@csrf<label>Nama lengkap<input name="name" value="{{ old('name',auth()->user()->name) }}" required></label><label>Email<input value="{{ auth()->user()->email }}" disabled></label>@if(auth()->user()->password)<h3>Ganti password (opsional)</h3><label>Password saat ini<input type="password" name="current_password"></label><label>Password baru<input type="password" name="password" minlength="8"></label><label>Konfirmasi password baru<input type="password" name="password_confirmation"></label>@endif<button class="btn primary">Simpan profil</button></form></section>
@endsection
