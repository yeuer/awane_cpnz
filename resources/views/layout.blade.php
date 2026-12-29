<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title','Awane CPNZ') · Awane CPNZ</title><link rel="stylesheet" href="{{ asset('build/app.css').'?v=5.1' }}"><script defer src="{{ asset('build/app.js') }}"></script>@stack('head')</head><body>
@auth
<div class="shell">
<aside class="sidebar" id="sidebar"><a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">A</span><span>Awane <b>CPNZ</b><small>Ruang persiapan CPNS</small></span></a>
<nav>
@if(auth()->user()->role==='admin')
<p class="nav-caption">ADMINISTRASI</p>
@foreach(['admin.dashboard'=>'Dashboard admin','admin.questions'=>'Bank soal','admin.taxonomy'=>'Kategori & topik','admin.configs'=>'Paket ujian','admin.users'=>'Pengguna','admin.attempts'=>'Riwayat peserta','admin.settings'=>'Pengaturan'] as $name=>$label)
<a class="{{ request()->routeIs($name.'*')?'active':'' }}" href="{{ route($name) }}"><span class="nav-dot"></span>{{ $label }}</a>
@endforeach
<p class="nav-caption">UJI COBA PRIBADI</p>
@foreach(['practice'=>'Latihan soal','cat'=>'Uji coba CAT','history'=>'Riwayat saya'] as $name=>$label)
<a class="{{ request()->routeIs($name.'*')?'active':'' }}" href="{{ route($name) }}"><span class="nav-dot"></span>{{ $label }}</a>
@endforeach
<a href="{{ route('collection','favorites') }}">☆ Soal favorit</a><a href="{{ route('collection','wrong') }}">↻ Soal pernah salah</a>
@else
<p class="nav-caption">BELAJAR</p>
@foreach(['dashboard'=>'Dashboard','practice'=>'Latihan soal','cat'=>'Simulasi CAT','history'=>'Riwayat ujian'] as $name=>$label)
<a class="{{ request()->routeIs($name.'*')?'active':'' }}" href="{{ route($name) }}"><span class="nav-dot"></span>{{ $label }}</a>
@endforeach
<p class="nav-caption">KOLEKSI</p>
<a href="{{ route('collection','favorites') }}">☆ Soal favorit</a><a href="{{ route('collection','wrong') }}">↻ Soal pernah salah</a>
@endif
</nav><div class="side-bottom"><a href="{{ route('profile') }}">Pengaturan profil</a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout">Keluar</button></form></div></aside>
<div class="main"><header class="topbar"><button class="mobile-toggle" aria-label="Buka menu" id="menu-toggle">☰</button><span class="breadcrumb">Awane CPNZ <span> / </span> @yield('title','Dashboard')</span><div class="user-chip"><span>{{ mb_substr(auth()->user()->name,0,1) }}</span><div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role==='admin'?'Administrator':'Peserta' }}</small></div></div></header><main class="content">
@else
<main class="auth-wrap"><div class="auth-brand"><a class="brand" href="{{ route('login') }}"><span class="brand-mark">A</span>Awane <b>CPNZ</b></a></div>
@endauth
@if(session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><b>Periksa kembali:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>@auth</div></div>@endauth
</body></html>
