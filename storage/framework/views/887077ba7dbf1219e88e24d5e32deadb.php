<?php $__env->startSection('title','Dashboard'); ?>
<?php $__env->startSection('content'); ?>
<?php ($announcement=\App\Models\AppSetting::where('key','announcement')->value('value')); ?>
<div class="hero"><div><span class="eyebrow">DASHBOARD PESERTA</span><h1>Halo, <?php echo e(auth()->user()->name); ?>!</h1><p>Fokus pada progresmu dan persiapkan ujian berikutnya.</p><div class="actions"><a href="<?php echo e(route('practice')); ?>" class="btn white">Mulai latihan</a><a href="<?php echo e(route('cat')); ?>" class="btn ghost">Simulasi CAT</a></div></div><div class="hero-visual"><span>TWK</span><span>TIU</span><span>TKP</span><b>CPNZ</b></div></div>
<?php if($announcement): ?><div class="notice"><?php echo e($announcement); ?></div><?php endif; ?>
<?php ($scores=$cats->map(fn($a)=>$a->result['total'])); ?>
<div class="metrics five"><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Total latihan','value' => $practice]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Total latihan','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($practice)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Total simulasi','value' => $catCount]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Total simulasi','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($catCount)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Nilai terakhir','value' => $scores->last()??'—']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Nilai terakhir','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($scores->last()??'—')]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Nilai tertinggi','value' => $high??'—']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Nilai tertinggi','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($high??'—')]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Rata-rata','value' => $catCount?number_format($avg,1,',','.'):'—']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Rata-rata','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($catCount?number_format($avg,1,',','.'):'—')]); ?>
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
<?php if($running->count()): ?><section class="panel"><h2>Lanjutkan sesi</h2><?php $__currentLoopData = $running; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="split line"><span><?php echo e($a->title); ?></span><a class="btn secondary" href="<?php echo e(route('exam.show',$a)); ?>">Lanjutkan</a></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></section><?php endif; ?>
<div class="cols two"><section class="panel"><div class="split"><h2>Perkembangan nilai</h2><span class="muted small">Persentase nilai CAT</span></div><?php if($cats->isEmpty()): ?><div class="empty">Grafik muncul setelah kamu menyelesaikan simulasi pertama.</div><?php else: ?><div class="chart" role="img" aria-label="Grafik persentase ujian"><?php $__currentLoopData = $cats->take(-12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="chart-col"><span><?php echo e($a->result['percentage']); ?>%</span><i style="height:<?php echo e(max(4,$a->result['percentage'])); ?>%"></i><small><?php echo e($a->finished_at->format('d/m')); ?></small></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?></section><section class="panel"><h2>Analisis kategori</h2><p class="muted small">Persentase pilihan terbaik dari jawaban yang terisi.</p><?php $__currentLoopData = ['TWK','TIU','TKP']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php ($p=$analysis->get($code)); ?><?php ($pct=$p&&$p->answered?round(100*$p->correct/$p->answered):0); ?><div class="progress-row"><div class="split"><b><?php echo e($code); ?></b><span><?php echo e($p?$pct.'%':'Belum ada data'); ?></span></div><div class="track"><i style="width:<?php echo e($pct); ?>%"></i></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></section></div>
<section class="panel"><h2>Rekomendasi latihan</h2><?php $__empty_1 = true; $__currentLoopData = $weak; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="split line"><div><b><?php echo e($t->name); ?></b><p class="muted small"><?php echo e($t->code); ?> · <?php echo e($t->wrong); ?> jawaban belum optimal</p></div><a class="btn secondary" href="<?php echo e(route('practice',['topic_id'=>$t->id])); ?>">Latihan topik</a></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p class="muted">Mulai latihan untuk menemukan topik yang perlu ditingkatkan.</p><?php endif; ?></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\awane_cpnz\resources\views\dashboard.blade.php ENDPATH**/ ?>