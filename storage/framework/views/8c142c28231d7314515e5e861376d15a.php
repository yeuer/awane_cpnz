<?php $__env->startSection('title','Hasil ujian'); ?>
<?php $__env->startPush('head'); ?><script defer src="<?php echo e(asset('build/result.js')); ?>"></script><?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
    $r=$attempt->result;
?>
<div class="split"><div><h1><?php echo e($attempt->title); ?> — Hasil</h1><p class="muted"><?php echo e($attempt->user->name); ?> · <?php echo e($attempt->finished_at->format('d M Y H:i')); ?></p></div><a class="btn secondary" href="<?php echo e($audit?route('admin.attempts'):route('history')); ?>">Kembali</a></div>
<div class="hero result-hero"><div><span class="eyebrow">NILAI TOTAL</span><h1><?php echo e($r['total']); ?> <small>/ <?php echo e($r['max']); ?></small></h1><p><?php echo e($r['percentage']); ?>% dari nilai maksimum · <?php echo e(gmdate('H:i:s',$r['duration_seconds'])); ?></p><?php if($r['passed']!==null): ?><span class="result-pill"><?php echo e($r['passed']?'Memenuhi passing grade paket':'Belum memenuhi passing grade paket'); ?></span><?php endif; ?></div><div class="result-ring"><?php echo e($r['percentage']); ?>%</div></div>
<div class="metrics three"><?php $__currentLoopData = $r['scores']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code=>$score): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => $code,'value' => $score.' / '.$r['maxes'][$code],'note' => $attempt->kind==='cat'?'Passing grade '.$attempt->rules[$code]['passing']:null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($code),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($score.' / '.$r['maxes'][$code]),'note' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($attempt->kind==='cat'?'Passing grade '.$attempt->rules[$code]['passing']:null)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<div class="metrics three"><?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Jawaban terbaik / benar','value' => $r['correct']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Jawaban terbaik / benar','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['correct'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Salah / kurang optimal','value' => $r['wrong']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Salah / kurang optimal','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['wrong'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['label' => 'Tidak dijawab','value' => $r['blank']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Tidak dijawab','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['blank'])]); ?>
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
<?php if(!$audit): ?><div class="actions"><a class="btn primary" href="<?php echo e(route('practice',['source'=>'wrong'])); ?>">Ulangi soal pernah salah</a><a class="btn secondary" href="<?php echo e(route('cat')); ?>">Simulasi lagi</a><a class="btn secondary" href="#pembahasan">Lihat pembahasan ↓</a></div><?php endif; ?>

<?php
    $selectedQuestion=$questions->firstWhere('position',request()->integer('soal',1))??$questions->first();
    $reviewRoute=$audit?'admin.attempts.audit':'exam.result';
    $reviewUrl=fn($position)=>route($reviewRoute,['attempt'=>$attempt,'soal'=>$position]).'#pembahasan';
    $states=$questions->mapWithKeys(function($q)use($feedback){
        $category=$q->snapshot['category'];
        $correct=$feedback[$q->id]['correct'];
        $state=$q->answer?->selected===null?'blank':($correct?'correct':'wrong');
        return [$q->id=>['type'=>$state,'label'=>match($state){'blank'=>'Tidak dijawab','correct'=>$category==='TKP'?'Terbaik':'Benar',default=>$category==='TKP'?'Kurang optimal':'Salah'}]];
    });
?>
<section class="result-review" id="pembahasan" aria-labelledby="review-title">
    <div class="split review-heading">
        <div><h2 id="review-title">Pembahasan soal</h2><p class="muted small">Pilih nomor untuk melihat jawaban dan pembahasannya.</p></div>
        <span class="tag">Ujian selesai</span>
    </div>
    <?php if($selectedQuestion): ?>
    <div class="exam-grid review-grid" id="review-grid" data-current="<?php echo e($selectedQuestion->position); ?>">
        <aside class="panel navigator review-navigator" aria-label="Navigasi pembahasan">
            <div class="split"><h2>Navigasi soal</h2><span class="small muted" id="review-counter">Soal <?php echo e($selectedQuestion->position); ?> / <?php echo e($questions->count()); ?></span></div>
            <div class="legend review-legend">
                <span><i class="review-correct"></i> Benar / terbaik (<?php echo e($r['correct']); ?>)</span>
                <span><i class="review-wrong"></i> Salah / kurang optimal (<?php echo e($r['wrong']); ?>)</span>
                <span><i class="review-blank"></i> Tidak dijawab (<?php echo e($r['blank']); ?>)</span>
            </div>
            <nav class="nav-grid review-numbers" id="review-numbers" aria-label="Nomor soal">
                <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $state=$states[$q->id];
                    ?>
                    <a class="nav-num review-<?php echo e($state['type']); ?><?php echo e($q->id===$selectedQuestion->id?' current':''); ?>" href="<?php echo e($reviewUrl($q->position)); ?>" data-review-position="<?php echo e($q->position); ?>" aria-label="Soal <?php echo e($q->position); ?>, <?php echo e($q->snapshot['category']); ?>, <?php echo e($state['label']); ?>" <?php if($q->id===$selectedQuestion->id): ?> aria-current="true" <?php endif; ?>><?php echo e($q->position); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
            <?php if($questions->count()>30): ?><p class="small muted">Gulir daftar untuk melihat semua nomor.</p><?php endif; ?>
        </aside>
        <div class="review-content" id="review-content">
            <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index=>$q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $s=$q->snapshot;
                    $f=$feedback[$q->id];
                    $state=$states[$q->id];
                    $selected=$q->answer?->selected;
                    $isFavorite=in_array($q->question_id,$favorites);
                ?>
                <article class="panel exam-panel review-question" data-review-question="<?php echo e($q->position); ?>" <?php if($q->id!==$selectedQuestion->id): ?> hidden <?php endif; ?>>
                    <div class="split">
                        <div><span class="tag"><?php echo e($s['category']); ?></span> <span class="small muted">Soal <?php echo e($q->position); ?> dari <?php echo e($questions->count()); ?></span> <a class="review-jump small" href="#review-numbers">Daftar soal ↑</a></div>
                        <span class="review-status review-<?php echo e($state['type']); ?>"><?php echo e($state['label']); ?> · <?php echo e($f['score']); ?> / <?php echo e($f['max']); ?> poin</span>
                    </div>
                    <h3 class="question-body" tabindex="-1"><?php echo e($s['body']); ?></h3>
                    <?php if($s['image_path']): ?><img class="question-image" src="<?php echo e(route('exam.image',[$attempt,$q])); ?>" loading="lazy" alt="Gambar soal <?php echo e($q->position); ?>"><?php endif; ?>
                    <div class="options review-options">
                        <?php $__currentLoopData = $s['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $isKey=$o['label']===$f['key'];
                                $isChosen=$selected===$o['label'];
                            ?>
                            <div class="review-choice<?php echo e($isKey?' review-correct':($isChosen?' review-wrong':'')); ?>">
                                <b class="review-letter"><?php echo e($o['label']); ?></b>
                                <div class="review-choice-content">
                                    <p><?php echo e($o['body']); ?></p>
                                    <div class="review-choice-meta">
                                        <?php if($isKey): ?><span class="review-status review-correct"><?php echo e($s['category']==='TKP'?'Pilihan terbaik':'Kunci jawaban'); ?></span><?php endif; ?>
                                        <?php if($isChosen): ?><span class="review-status <?php echo e($isKey?'review-correct':'review-wrong'); ?>"><?php echo e($audit?'Pilihan peserta':'Jawaban Anda'); ?></span><?php endif; ?>
                                        <span class="small muted"><?php echo e($f['option_scores'][$o['label']]); ?> poin</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php if($state['type']==='blank'): ?><div class="review-unanswered">Soal ini tidak dijawab.</div><?php endif; ?>
                    <div class="notice review-explanation">
                        <h3>Pembahasan</h3>
                        <p class="preline"><?php echo e($f['explanation']); ?></p>
                        <?php if($s['reference']): ?><small>Sumber: <?php echo e($s['reference']); ?></small><?php endif; ?>
                    </div>
                    <?php if(!$audit): ?>
                    <form method="post" action="<?php echo e(route('exam.favorite',[$attempt,$q])); ?>">
                        <?php echo csrf_field(); ?><input type="hidden" name="remove" value="<?php echo e($isFavorite?1:0); ?>">
                        <button type="submit" class="btn secondary"><?php echo e($isFavorite?'★ Hapus favorit':'☆ Tambah favorit'); ?></button>
                    </form>
                    <?php endif; ?>
                    <div class="exam-footer review-footer">
                        <?php if($index>0): ?><a class="btn secondary" href="<?php echo e($reviewUrl($questions[$index-1]->position)); ?>" data-review-position="<?php echo e($questions[$index-1]->position); ?>">← Sebelumnya</a><?php else: ?><button class="btn secondary" type="button" disabled>← Sebelumnya</button><?php endif; ?>
                        <?php if($index<$questions->count()-1): ?><a class="btn primary" href="<?php echo e($reviewUrl($questions[$index+1]->position)); ?>" data-review-position="<?php echo e($questions[$index+1]->position); ?>">Berikutnya →</a><?php else: ?><button class="btn primary" type="button" disabled>Berikutnya →</button><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <?php else: ?>
        <div class="empty">Tidak ada soal untuk dibahas.</div>
    <?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\awane_cpnz\resources\views\exam\result.blade.php ENDPATH**/ ?>