@extends('layout')
@section('title',$source==='favorites'?'Soal favorit':'Soal pernah salah')
@section('content')
<div class="split"><h1>@yield('title')</h1><a class="btn primary" href="{{ route('practice',['source'=>$source]) }}">Latihan dari koleksi</a></div><section class="panel">@forelse($questions as $q)<div class="line"><span class="tag">{{ $q->category->code }}</span><p class="preline">{{ $q->body }}</p><small>{{ $q->topic->name }} · {{ $q->difficulty }}</small></div>@empty<div class="empty">Belum ada soal dalam koleksi ini.</div>@endforelse{{ $questions->links('partials.pagination') }}</section>
@endsection
