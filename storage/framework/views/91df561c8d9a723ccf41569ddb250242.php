<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><title><?php echo $__env->yieldContent('title','Awane CPNZ'); ?> · Awane CPNZ</title><link rel="stylesheet" href="<?php echo e(asset('build/app.css').'?v=5.1'); ?>"><script defer src="<?php echo e(asset('build/app.js')); ?>"></script><?php echo $__env->yieldPushContent('head'); ?></head><body>
<?php if(auth()->guard()->check()): ?>
<div class="shell">
<aside class="sidebar" id="sidebar"><a class="brand" href="<?php echo e(route('dashboard')); ?>"><span class="brand-mark">A</span><span>Awane <b>CPNZ</b><small>Ruang persiapan CPNS</small></span></a>
<nav>
<?php if(auth()->user()->role==='admin'): ?>
<p class="nav-caption">ADMINISTRASI</p>
<?php $__currentLoopData = ['admin.dashboard'=>'Dashboard admin','admin.questions'=>'Bank soal','admin.taxonomy'=>'Kategori & topik','admin.configs'=>'Paket ujian','admin.users'=>'Pengguna','admin.attempts'=>'Riwayat peserta','admin.settings'=>'Pengaturan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<a class="<?php echo e(request()->routeIs($name.'*')?'active':''); ?>" href="<?php echo e(route($name)); ?>"><span class="nav-dot"></span><?php echo e($label); ?></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<p class="nav-caption">UJI COBA PRIBADI</p>
<?php $__currentLoopData = ['practice'=>'Latihan soal','cat'=>'Uji coba CAT','history'=>'Riwayat saya']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<a class="<?php echo e(request()->routeIs($name.'*')?'active':''); ?>" href="<?php echo e(route($name)); ?>"><span class="nav-dot"></span><?php echo e($label); ?></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<a href="<?php echo e(route('collection','favorites')); ?>">☆ Soal favorit</a><a href="<?php echo e(route('collection','wrong')); ?>">↻ Soal pernah salah</a>
<?php else: ?>
<p class="nav-caption">BELAJAR</p>
<?php $__currentLoopData = ['dashboard'=>'Dashboard','practice'=>'Latihan soal','cat'=>'Simulasi CAT','history'=>'Riwayat ujian']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<a class="<?php echo e(request()->routeIs($name.'*')?'active':''); ?>" href="<?php echo e(route($name)); ?>"><span class="nav-dot"></span><?php echo e($label); ?></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<p class="nav-caption">KOLEKSI</p>
<a href="<?php echo e(route('collection','favorites')); ?>">☆ Soal favorit</a><a href="<?php echo e(route('collection','wrong')); ?>">↻ Soal pernah salah</a>
<?php endif; ?>
</nav><div class="side-bottom"><a href="<?php echo e(route('profile')); ?>">Pengaturan profil</a><form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button class="logout">Keluar</button></form></div></aside>
<div class="main"><header class="topbar"><button class="mobile-toggle" aria-label="Buka menu" id="menu-toggle">☰</button><span class="breadcrumb">Awane CPNZ <span> / </span> <?php echo $__env->yieldContent('title','Dashboard'); ?></span><div class="user-chip"><span><?php echo e(mb_substr(auth()->user()->name,0,1)); ?></span><div><b><?php echo e(auth()->user()->name); ?></b><small><?php echo e(auth()->user()->role==='admin'?'Administrator':'Peserta'); ?></small></div></div></header><main class="content">
<?php else: ?>
<main class="auth-wrap"><div class="auth-brand"><a class="brand" href="<?php echo e(route('login')); ?>"><span class="brand-mark">A</span>Awane <b>CPNZ</b></a></div>
<?php endif; ?>
<?php if(session('status')): ?><div class="notice success" role="status"><?php echo e(session('status')); ?></div><?php endif; ?>
<?php if($errors->any()): ?><div class="notice error" role="alert"><b>Periksa kembali:</b><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
<?php echo $__env->yieldContent('content'); ?>
</main><?php if(auth()->guard()->check()): ?></div></div><?php endif; ?>
</body></html>
<?php /**PATH C:\laragon\www\awane_cpnz\resources\views/layout.blade.php ENDPATH**/ ?>