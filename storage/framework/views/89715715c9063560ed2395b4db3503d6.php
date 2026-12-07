<?php $__env->startSection('title', 'Kelas Saya'); ?>

<?php $__env->startSection('content'); ?>
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Kelas Saya</h1>
        <p>Kelas yang sudah Anda ikuti</p>
    </div>
    <?php if($enrolledKelas->count() && isset($targetKelasList) && $targetKelasList->isNotEmpty()): ?>
        <button type="button" class="btn btn-outline btn-sm" data-modal-target="#modal-pindah-kelas">
            Ajukan Pindah Kelas
        </button>
    <?php endif; ?>
</div>

<?php if($enrolledKelas->count()): ?>
<div class="grid grid-3">
    <?php $__currentLoopData = $enrolledKelas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kelas): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e(url('/mahasiswa/kelas/' . $kelas->id)); ?>" class="card card-kelas" style="text-decoration:none;color:inherit;">
        <?php if($kelas->thumbnail): ?>
            <img src="<?php echo e(asset($kelas->thumbnail)); ?>" alt="<?php echo e($kelas->nama_kelas); ?>" class="card-img-top">
        <?php else: ?>
            <div style="width:100%;aspect-ratio:16/9;background:linear-gradient(135deg,var(--primary-fixed),var(--secondary-fixed));display:flex;align-items:center;justify-content:center;">
                <svg width="48" height="48" fill="none" stroke="var(--on-primary-fixed-variant)" stroke-width="1.5" viewBox="0 0 24 24" opacity="0.5"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </div>
        <?php endif; ?>
        <div class="card-body">
            <div class="card-instructor mb-sm">
                <img src="<?php echo e($kelas->pengajar->foto_profile ? asset($kelas->pengajar->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($kelas->pengajar->nama).'&size=32&background=cce5ff&color=004b73'); ?>" alt="">
                <?php echo e($kelas->pengajar->nama); ?>

            </div>
            <h3 class="card-title"><?php echo e($kelas->nama_kelas); ?></h3>
            <p class="card-desc"><?php echo e($kelas->deskripsi); ?></p>
            <div class="mt-md">
                <div class="progress-label">
                    <span>Progress</span>
                    <span><?php echo e($kelas->submitted); ?>/<?php echo e($kelas->total_tugas); ?> tugas</span>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?php echo e($kelas->progress); ?>%"></div>
                </div>
            </div>
        </div>
    </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php else: ?>
<div class="empty-state">
    <svg width="64" height="64" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
    <h3>Belum Ada Kelas</h3>
    <p>Mulai belajar dengan membeli kelas pertamamu.</p>
    <a href="<?php echo e(url('/mahasiswa/beli-kelas')); ?>" class="btn btn-primary">Cari Kelas</a>
</div>
<?php endif; ?>

<?php if(isset($pindahRequests) && $pindahRequests->isNotEmpty()): ?>
<div class="card mt-xl" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center">
        <h3 class="headline-sm" style="margin:0;">Riwayat Pengajuan Pindah Kelas</h3>
        <span class="badge badge-neutral"><?php echo e($pindahRequests->count()); ?> pengajuan</span>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kelas Asal</th>
                        <th>Kelas Tujuan</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Catatan Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $pindahRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $req): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($req->kelasAsal->nama_kelas ?? '-'); ?></td>
                        <td><strong><?php echo e($req->kelasTujuan->nama_kelas ?? '-'); ?></strong></td>
                        <td class="body-sm text-muted"><?php echo e($req->alasan); ?></td>
                        <td>
                            <?php if($req->status === 'pending'): ?>
                                <span class="badge badge-warning">Menunggu Persetujuan</span>
                            <?php elseif($req->status === 'approved'): ?>
                                <span class="badge badge-success">Disetujui</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Ditolak</span>
                            <?php endif; ?>
                        </td>
                        <td class="body-sm text-muted"><?php echo e($req->catatan_admin ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if($enrolledKelas->count() && isset($targetKelasList) && $targetKelasList->isNotEmpty()): ?>
<div class="modal-overlay" id="modal-pindah-kelas">
    <div class="modal">
        <div class="modal-header">
            <h3>Ajukan Pindah Kelas</h3>
            <button class="modal-close" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="<?php echo e(route('mahasiswa.pindah-kelas.store')); ?>">
            <?php echo csrf_field(); ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Kelas Asal (Saat Ini) <span class="required">✱</span></label>
                    <select class="form-control" name="kelas_asal_id" required>
                        <option value="">— Pilih Kelas yang Diikuti —</option>
                        <?php $__currentLoopData = $enrolledKelas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($k->id); ?>"><?php echo e($k->nama_kelas); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kelas Tujuan <span class="required">✱</span></label>
                    <select class="form-control" name="kelas_tujuan_id" required>
                        <option value="">— Pilih Kelas Tujuan —</option>
                        <?php $__currentLoopData = $targetKelasList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($tk->id); ?>"><?php echo e($tk->nama_kelas); ?> — <?php echo e($tk->pengajar->nama ?? '-'); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Pindah Kelas <span class="required">✱</span></label>
                    <textarea class="form-control" name="alasan" placeholder="Jelaskan alasan Anda ingin pindah kelas..." required style="min-height:90px;"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/mahasiswa/kelas/index.blade.php ENDPATH**/ ?>