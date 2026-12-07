<?php $__env->startSection('title', $kelas->nama_kelas); ?>

<?php $__env->startSection('content'); ?>
<a href="<?php echo e(url('/mahasiswa/kelas')); ?>" class="body-sm text-muted d-inline-flex align-center gap-xs mb-sm" style="text-decoration:none;">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Kembali ke Kelas Saya
</a>

<div class="d-flex justify-between align-start flex-wrap gap-md mb-xl">
    <div style="flex:1;min-width:0;">
        <h1 class="headline-lg"><?php echo e($kelas->nama_kelas); ?></h1>
        <p class="text-muted mt-sm"><?php echo e($kelas->deskripsi); ?></p>
        <div class="d-flex align-center gap-sm mt-md">
            <img src="<?php echo e($kelas->pengajar->foto_profile ? asset($kelas->pengajar->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($kelas->pengajar->nama).'&size=40&background=cce5ff&color=004b73'); ?>" alt="" class="avatar" style="width:36px;height:36px;">
            <div>
                <div class="body-sm fw-600"><?php echo e($kelas->pengajar->nama); ?></div>
                <div class="body-sm text-muted">Pengajar</div>
            </div>
        </div>
    </div>
</div>


<h2 class="headline-md mb-sm">Jadwal Pertemuan & Tugas</h2>
<p class="body-sm text-muted mb-lg">Klik judul pertemuan untuk membuka detail modul dan pilihan pengerjaan kuis.</p>

<?php if($kelas->pertemuan->count()): ?>
<ul class="timeline">
    <?php $__currentLoopData = $kelas->pertemuan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <li class="timeline-item <?php echo e($item->isTugas() ? 'task' : ''); ?> <?php echo e(isset($submissions[$item->id]) ? 'completed' : ''); ?>">
        
        <button type="button" class="modul-trigger" aria-expanded="false">
            <div class="modul-trigger-main">
                <div class="timeline-date">
                    <?php echo e($item->tanggal->format('d M Y')); ?>

                    · <span class="badge <?php echo e($item->isTugas() ? 'badge-warning' : 'badge-primary'); ?>"><?php echo e($item->isTugas() ? 'Tugas' : 'Pertemuan'); ?></span>
                    <?php if($item->isTugas() && isset($submissions[$item->id])): ?>
                        <span class="badge badge-success">Dikumpulkan</span>
                    <?php endif; ?>
                    <?php if(isset($absensiMap[$item->id])): ?>
                        <?php $absensiStatus = $absensiMap[$item->id]->status; ?>
                        <?php if($absensiStatus === 'hadir'): ?>
                            <span class="badge badge-success">✅ Hadir</span>
                        <?php elseif($absensiStatus === 'izin'): ?>
                            <span class="badge badge-warning">📝 Izin</span>
                        <?php else: ?>
                            <span class="badge badge-error">❌ Tidak Hadir</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if($item->kuis->count()): ?>
                        <span class="badge badge-neutral">📝 <?php echo e($item->kuis->count()); ?> Kuis</span>
                    <?php endif; ?>
                    <?php if($item->safe_meeting_url): ?>
                        <span class="badge badge-primary">📹 <?php echo e($item->meeting_platform); ?></span>
                    <?php endif; ?>
                </div>
                <div class="timeline-title" style="color: var(--on-surface);">
                    <?php echo e($item->judul); ?>

                </div>
            </div>
            <span class="modul-chevron" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
            </span>
        </button>

        
        <div class="modul-collapse">
            <div class="modul-collapse-inner">
                <div class="modul-panel">
                    <?php if($item->deskripsi): ?>
                        <div class="timeline-body" style="margin-top:0;"><?php echo e($item->deskripsi); ?></div>
                    <?php endif; ?>

                    
                    <div class="d-flex align-center gap-xs flex-wrap mt-sm">
                        <?php if($item->materiFiles->count()): ?>
                            <span class="badge badge-neutral body-sm">📎 <?php echo e($item->materiFiles->count()); ?> file materi</span>
                        <?php endif; ?>
                        <?php if($item->youtube_url): ?>
                            <span class="badge badge-neutral body-sm">▶ Video materi</span>
                        <?php endif; ?>
                        <?php if($item->isTugas() && $item->deadline): ?>
                            <span class="badge <?php echo e(now()->gt($item->deadline) ? 'badge-error' : 'badge-neutral'); ?> body-sm">
                                ⏰ <?php echo e($item->deadline->format('d M H:i')); ?>

                            </span>
                        <?php endif; ?>
                        <?php if($item->isTugas() && isset($submissions[$item->id]) && $submissions[$item->id]->nilai !== null): ?>
                            <span class="badge badge-primary body-sm">Nilai Tugas: <?php echo e($submissions[$item->id]->nilai); ?></span>
                        <?php endif; ?>
                    </div>

                    
                    <div class="d-flex align-center gap-sm flex-wrap mt-md">
                        <?php if($item->safe_meeting_url): ?>
                            <a href="<?php echo e($item->safe_meeting_url); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                📹 Gabung <?php echo e($item->meeting_platform); ?> ↗
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo e(url('/mahasiswa/pertemuan/' . $item->id)); ?>" class="btn btn-outline btn-sm">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/></svg>
                            Buka Modul & Materi
                        </a>
                    </div>

                    <?php if($item->materiFiles->count()): ?>
                    <div class="mt-sm d-flex flex-wrap gap-xs align-center">
                        <span class="body-xs text-muted fw-600">Baca Langsung:</span>
                        <?php $__currentLoopData = $item->materiFiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mFile): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $mExt = strtoupper(pathinfo($mFile->file_name, PATHINFO_EXTENSION) ?: 'FILE');
                                $mPreviewUrl = route('mahasiswa.materi.preview', $mFile) . ($mExt === 'PDF' ? '#toolbar=0&navpanes=0' : '');
                            ?>
                            <button type="button"
                                    class="btn btn-primary btn-sm"
                                    data-preview-url="<?php echo e($mPreviewUrl); ?>"
                                    data-file-name="<?php echo e($mFile->file_name); ?>"
                                    onclick="openKelasMateriModal(this)">
                                👁 <?php echo e(Str::limit($mFile->file_name, 34)); ?>

                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>

                    
                    <?php if($item->kuis->count()): ?>
                    <div class="mt-md" style="padding-top: 12px; border-top: 1px dashed var(--outline-variant); display:grid; gap:8px;">
                        <div class="body-xs text-muted fw-600">Pilihan Kuis Modul Ini:</div>
                        <?php $__currentLoopData = $item->kuis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kuis): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $hasilKuis = $kuis->hasil->where('mahasiswa_id', auth()->id())->first();
                            $isCompleted = $hasilKuis && $hasilKuis->isCompleted();
                            $kuisKkm = $kuis->effectiveKkm();
                            $lulus = $isCompleted && $hasilKuis->nilai >= $kuisKkm;
                        ?>
                        <div style="padding:10px 14px; border-radius:var(--radius-sm); background:var(--surface-container-low); border:1px solid var(--outline-variant); border-left:3px solid <?php echo e($isCompleted ? ($lulus ? 'var(--success)' : 'var(--error)') : 'var(--primary)'); ?>; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="min-width:200px; flex:1;">
                                <div class="d-flex align-center gap-xs flex-wrap">
                                    <strong class="body-sm">📝 <?php echo e($kuis->judul); ?></strong>
                                    <?php if($isCompleted): ?>
                                        <span class="badge <?php echo e($lulus ? 'badge-success' : 'badge-danger'); ?>" style="font-size:10px;">
                                            <?php echo e($lulus ? '✅ Lulus KKM (' . $hasilKuis->nilai . ')' : '❌ Belum Lulus (' . $hasilKuis->nilai . ')'); ?>

                                        </span>
                                    <?php elseif($kuis->isExpired()): ?>
                                        <span class="badge badge-danger" style="font-size:10px;">Expired</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary" style="font-size:10px;">Tersedia</span>
                                    <?php endif; ?>
                                </div>
                                <div class="body-xs text-muted mt-xs">
                                    <?php echo e($kuis->soal->count()); ?> soal · <?php echo e($kuis->durasi_menit); ?> menit · KKM <?php echo e($kuisKkm); ?>

                                    <?php if($kuis->deadline): ?>
                                        · Deadline: <?php echo e($kuis->deadline->format('d M H:i')); ?>

                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-xs flex-wrap">
                                <?php if($isCompleted): ?>
                                    <a href="<?php echo e(route('mahasiswa.kuis.hasil', $kuis)); ?>" class="btn btn-outline btn-sm">Lihat Hasil</a>
                                <?php elseif(!$kuis->isExpired()): ?>
                                    <a href="<?php echo e(route('mahasiswa.kuis.show', $kuis)); ?>" class="btn btn-primary btn-sm">Kerjakan Kuis</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>
<?php else: ?>
<div class="empty-state">
    <p>Belum ada pertemuan untuk kelas ini.</p>
</div>
<?php endif; ?>


<?php if(isset($unassignedKuis) && $unassignedKuis->count()): ?>
<h2 class="headline-md mb-lg mt-xl">Kuis Lainnya</h2>
<div class="d-flex gap-md flex-wrap">
    <?php $__currentLoopData = $unassignedKuis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kuis): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $hasilKuis = $kuis->hasil->where('mahasiswa_id', auth()->id())->first();
        $isCompleted = $hasilKuis && $hasilKuis->isCompleted();
    ?>
    <div class="card" style="flex:1; min-width:260px; max-width:380px; cursor:default; border-top:3px solid <?php echo e($isCompleted ? 'var(--secondary)' : 'var(--primary)'); ?>;">
        <div class="card-body">
            <div class="d-flex justify-between align-center mb-sm">
                <h4 class="headline-sm" style="margin:0;"><?php echo e($kuis->judul); ?></h4>
                <?php if($isCompleted): ?>
                    <span class="badge badge-success">Selesai</span>
                <?php elseif($kuis->isExpired()): ?>
                    <span class="badge badge-danger">Expired</span>
                <?php else: ?>
                    <span class="badge badge-primary">Tersedia</span>
                <?php endif; ?>
            </div>
            <?php if($kuis->deskripsi): ?>
                <p class="body-sm text-muted mb-sm"><?php echo e(Str::limit($kuis->deskripsi, 60)); ?></p>
            <?php endif; ?>
            <div class="d-flex gap-sm flex-wrap mb-sm">
                <span class="badge badge-neutral"><?php echo e($kuis->soal->count()); ?> soal</span>
                <span class="badge badge-neutral"><?php echo e($kuis->durasi_menit); ?> mnt</span>
                <span class="badge badge-warning">KKM: <?php echo e($kuis->effectiveKkm()); ?></span>
                <?php if($kuis->deadline): ?>
                    <span class="badge <?php echo e($kuis->isExpired() ? 'badge-danger' : 'badge-warning'); ?>"><?php echo e($kuis->deadline->format('d M H:i')); ?></span>
                <?php endif; ?>
            </div>
            <?php if($isCompleted): ?>
                <?php $lulus = $hasilKuis->nilai >= $kuis->effectiveKkm(); ?>
                <div class="body-sm mb-xs" style="color:<?php echo e($lulus ? 'var(--secondary)' : 'var(--error)'); ?>;">
                    <strong>Nilai: <?php echo e($hasilKuis->nilai); ?></strong> · <?php echo e($hasilKuis->total_benar); ?>/<?php echo e($hasilKuis->max_poin); ?> benar
                </div>
                <div class="mb-sm">
                    <span class="badge <?php echo e($lulus ? 'badge-success' : 'badge-danger'); ?>">
                        <?php echo e($lulus ? '✅ Lulus KKM' : '❌ Tidak Lulus KKM'); ?>

                    </span>
                </div>
                <a href="<?php echo e(route('mahasiswa.kuis.hasil', $kuis)); ?>" class="btn btn-outline btn-sm">Lihat Hasil</a>
            <?php elseif(!$kuis->isExpired()): ?>
                <a href="<?php echo e(route('mahasiswa.kuis.show', $kuis)); ?>" class="btn btn-primary btn-sm">Kerjakan Kuis</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php endif; ?>


<div class="modal-overlay" id="modal-materi-preview">
    <div class="modal" style="max-width: 960px; width: 95vw;">
        <div class="modal-header">
            <h3 id="kelas-preview-title" style="margin:0; font-size:16px;">Pratinjau Isi Modul</h3>
            <div class="d-flex align-center gap-xs">
                <a id="kelas-preview-tab" href="#" target="_blank" class="btn btn-outline btn-sm">Tab Baru</a>
                <button class="modal-close" aria-label="Close" onclick="closeKelasMateriModal()">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>
        <div class="modal-body" style="padding:0;">
            <iframe id="kelas-preview-frame"
                    src="about:blank"
                    title="Pratinjau Isi Modul"
                    style="width:100%; height:72vh; border:none; display:block; background:#f5f3ee;"></iframe>
        </div>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script>
function openKelasMateriModal(btn) {
    document.getElementById('kelas-preview-title').textContent = btn.dataset.fileName;
    document.getElementById('kelas-preview-tab').href = btn.dataset.previewUrl;
    document.getElementById('kelas-preview-frame').src = btn.dataset.previewUrl;
    document.getElementById('modal-materi-preview').classList.add('active');
}

function closeKelasMateriModal() {
    document.getElementById('modal-materi-preview').classList.remove('active');
    document.getElementById('kelas-preview-frame').src = 'about:blank';
}
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/mahasiswa/kelas/show.blade.php ENDPATH**/ ?>