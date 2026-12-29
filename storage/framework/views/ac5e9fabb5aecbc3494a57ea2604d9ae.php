<?php $__env->startSection('title','Dashboard admin'); ?>
<?php $__env->startSection('content'); ?>
<div class="hero"><div><span class="eyebrow">PANEL ADMINISTRATOR</span><h1>Kelola Awane CPNZ</h1><p>Pantau bank soal, pengguna, dan hasil pembelajaran.</p><a class="btn white" href="<?php echo e(route('admin.questions.create')); ?>">+ Tambah soal</a> <a class="btn white" href="<?php echo e(route('cat')); ?>">Uji coba CAT</a> <a class="btn white" href="<?php echo e(route('practice')); ?>">Latihan soal</a></div><div class="hero-visual"><span>TWK</span><span>TIU</span><span>TKP</span><b>CAT</b></div></div>
<div class="metrics four"><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Total pengguna','value' => \App\Models\User::count()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Total pengguna','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Models\User::count())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Peserta aktif 30 hari','value' => $active,'note' => 'dari '.$participants.' peserta']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Peserta aktif 30 hari','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($active),'note' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('dari '.$participants.' peserta')]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Soal aktif','value' => $cat->sum('questions_count')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Soal aktif','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cat->sum('questions_count'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Simulasi selesai','value' => $stats['count']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Simulasi selesai','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($stats['count'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?></div>
<div class="cols two"><section class="panel"><h2>Distribusi bank soal aktif</h2><?php $__currentLoopData = $cat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="progress-row"><div class="split"><b><?php echo e($c->code); ?></b><span><?php echo e($c->questions_count); ?> soal</span></div><div class="track"><i style="width:<?php echo e(100*$c->questions_count/max(1,$cat->sum('questions_count'))); ?>%"></i></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></section><section class="panel"><h2>Statistik hasil CAT peserta</h2><div class="mini-metrics"><div><small>Rata-rata</small><strong><?php echo e(round($stats['avg']??0,1)); ?>%</strong></div><div><small>Memenuhi PG</small><strong><?php echo e($stats['pass']); ?></strong></div><div><small>Belum memenuhi</small><strong><?php echo e($stats['fail']); ?></strong></div></div><a href="<?php echo e(route('admin.attempts')); ?>">Lihat riwayat peserta</a></section></div>
<section class="panel"><h2>Aktivitas terbaru</h2><?php $__empty_1 = true; $__currentLoopData = $activities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="split line"><div><b><?php echo e($a->action); ?></b><small><?php echo e($a->user?->name??'Sistem'); ?></small></div><span class="muted small"><?php echo e($a->created_at->format('d/m H:i')); ?></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="empty">Belum ada aktivitas.</div><?php endif; ?></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\awane_cpnz\resources\views\admin\dashboard.blade.php ENDPATH**/ ?>