@extends('layout')
@section('title','Pengaturan')
@section('content')
<h1>Pengaturan aplikasi</h1><section class="panel narrow"><form method="post" class="stack">@csrf<label>Pengumuman dashboard<textarea name="announcement" rows="4">{{ old('announcement',$settings['announcement']??'') }}</textarea></label><label>Catatan aturan ujian<textarea name="blueprint_note" rows="4" required>{{ old('blueprint_note',$settings['blueprint_note']??'Aturan contoh, bukan ketentuan resmi CPNS 2026.') }}</textarea></label><button class="btn primary">Simpan pengaturan</button></form></section>
@endsection
