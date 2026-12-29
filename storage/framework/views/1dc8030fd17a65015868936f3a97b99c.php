<?php $__env->startSection('title','Pengaturan'); ?>
<?php $__env->startSection('content'); ?>
<h1>Pengaturan aplikasi</h1><section class="panel narrow"><form method="post" class="stack"><?php echo csrf_field(); ?><label>Pengumuman dashboard<textarea name="announcement" rows="4"><?php echo e(old('announcement',$settings['announcement']??'')); ?></textarea></label><label>Catatan aturan ujian<textarea name="blueprint_note" rows="4" required><?php echo e(old('blueprint_note',$settings['blueprint_note']??'Aturan contoh, bukan ketentuan resmi CPNS 2026.')); ?></textarea></label><button class="btn primary">Simpan pengaturan</button></form></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\awane_cpnz\resources\views\admin\settings.blade.php ENDPATH**/ ?>