<?php $__env->startSection('title', $pertemuan->judul); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header">
    <a href="<?php echo e(url('/mahasiswa/kelas/' . $kelas->id)); ?>" class="btn btn-ghost btn-sm mb-sm" style="margin-left: -8px;">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        Kembali ke <?php echo e($kelas->nama_kelas); ?>

    </a>
    <h1><?php echo e($pertemuan->judul); ?></h1>
    <div class="d-flex align-center gap-sm flex-wrap mt-xs">
        <span class="badge <?php echo e($pertemuan->isTugas() ? 'badge-warning' : 'badge-primary'); ?>"><?php echo e(ucfirst($pertemuan->tipe)); ?></span>
        <span class="text-muted body-sm"><?php echo e($pertemuan->tanggal->translatedFormat('d F Y')); ?></span>
        <?php if($pertemuan->isTugas() && $pertemuan->deadline): ?>
            <?php $isLate = now()->greaterThan($pertemuan->deadline); ?>
            <span class="badge <?php echo e($isLate ? 'badge-error' : 'badge-neutral'); ?>">
                Deadline: <?php echo e($pertemuan->deadline->translatedFormat('d M Y H:i')); ?>

                <?php echo e($isLate ? '(Lewat)' : ''); ?>

            </span>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-2" style="margin-bottom: var(--space-xl);">
    
    <div class="card">
        <div class="card-body">
            <h3 class="headline-sm mb-md">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align: middle;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Deskripsi
            </h3>
            <?php if($pertemuan->deskripsi): ?>
                <p><?php echo e($pertemuan->deskripsi); ?></p>
            <?php else: ?>
                <p class="text-muted">Tidak ada deskripsi.</p>
            <?php endif; ?>

            <?php if($pertemuan->isTugas() && $pertemuan->instruksi_tugas): ?>
                <div class="mt-lg" style="padding: var(--space-md); background: var(--surface-container-low); border-radius: var(--radius-sm); border-left: 3px solid var(--tertiary);">
                    <span class="fw-600 body-sm" style="color: var(--tertiary);">📋 Instruksi Tugas</span>
                    <p class="mt-xs"><?php echo e($pertemuan->instruksi_tugas); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="card">
        <div class="card-body">
            <h3 class="headline-sm mb-md">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align: middle;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Status Anda
            </h3>

            
            <div class="mb-lg" style="padding: var(--space-md); border-radius: var(--radius-sm); border: 1px solid var(--outline-variant);">
                <span class="body-sm fw-600">Absensi:</span>
                <?php if($absensi): ?>
                    <?php if($absensi->status === 'hadir'): ?>
                        <span class="badge badge-success" style="margin-left: 8px;">✅ Hadir</span>
                    <?php elseif($absensi->status === 'izin'): ?>
                        <span class="badge badge-warning" style="margin-left: 8px;">📝 Izin</span>
                    <?php else: ?>
                        <span class="badge badge-error" style="margin-left: 8px;">❌ Tidak Hadir</span>
                    <?php endif; ?>
                    <?php if($absensi->keterangan): ?>
                        <p class="body-sm text-muted mt-xs"><?php echo e($absensi->keterangan); ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="badge badge-neutral" style="margin-left: 8px;">Belum dicatat</span>
                <?php endif; ?>
            </div>

            
            <?php if($pertemuan->isTugas()): ?>
                <div style="padding: var(--space-md); border-radius: var(--radius-sm); border: 1px solid var(--outline-variant);">
                    <span class="body-sm fw-600">Tugas:</span>
                    <?php if($submission): ?>
                        <span class="badge badge-success" style="margin-left: 8px;">✅ Sudah dikumpulkan</span>
                        <div class="mt-sm">
                            <a href="<?php echo e(asset($submission->file_path)); ?>" target="_blank" class="timeline-file" style="display:inline-flex;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Lihat File Saya
                            </a>
                        </div>
                        <?php if($submission->catatan): ?>
                            <p class="body-sm text-muted mt-xs">Catatan: <?php echo e($submission->catatan); ?></p>
                        <?php endif; ?>
                        <?php if($submission->nilai !== null): ?>
                            <div class="mt-sm" style="padding: var(--space-sm) var(--space-md); background: var(--primary-fixed); border-radius: var(--radius-sm);">
                                <span class="body-sm">Nilai: </span>
                                <span class="fw-700" style="font-size: var(--font-size-xl); color: var(--primary);"><?php echo e($submission->nilai); ?></span>
                                <span class="body-sm text-muted">/100</span>
                            </div>
                        <?php else: ?>
                            <p class="body-sm text-muted mt-sm">⏳ Menunggu penilaian dari pengajar.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge badge-error" style="margin-left: 8px;">❌ Belum dikumpulkan</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<?php if($pertemuan->safe_meeting_url): ?>
<div class="card" style="margin-bottom: var(--space-xl); cursor: default; border-left: 4px solid var(--primary); background: var(--surface-container-low);">
    <div class="card-body d-flex justify-between align-center flex-wrap gap-md">
        <div>
            <div class="d-flex align-center gap-xs mb-xs">
                <span class="badge badge-primary">Live Session · <?php echo e($pertemuan->meeting_platform); ?></span>
            </div>
            <h3 class="headline-sm" style="margin: 0;">📹 Ruang Pertemuan <?php echo e($pertemuan->meeting_platform); ?></h3>
            <p class="body-xs text-muted" style="margin: 4px 0 0; word-break: break-all;"><?php echo e($pertemuan->safe_meeting_url); ?></p>
        </div>
        <a href="<?php echo e($pertemuan->safe_meeting_url); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-primary">
            Gabung <?php echo e($pertemuan->meeting_platform); ?> Sekarang ↗
        </a>
    </div>
</div>
<?php endif; ?>


<?php if($pertemuan->youtubeEmbedId): ?>
<div class="card" style="margin-bottom: var(--space-xl);">
    <div class="card-body">
        <h3 class="headline-sm mb-md">
            <svg width="20" height="20" fill="red" viewBox="0 0 24 24" style="vertical-align:middle; margin-right:6px;">
                <path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
            </svg>
            Video Materi
        </h3>

        
        <div style="position:relative; width:100%; aspect-ratio:16/9; border-radius:10px; overflow:hidden; background:#000;">

            
            <iframe
                src="https://www.youtube-nocookie.com/embed/<?php echo e($pertemuan->youtubeEmbedId); ?>?rel=0&modestbranding=1&showinfo=0&iv_load_policy=3&color=white&disablekb=0&fs=1"
                width="100%" height="100%"
                frameborder="0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                style="display:block; position:absolute; top:0; left:0; width:100%; height:100%;">
            </iframe>

            
            <div style="
                position:absolute; top:0; left:0; right:0;
                height: 15%;
                z-index: 10;
                cursor: default;
            "></div>

            
            <div style="
                position:absolute; bottom:40px; right:0;
                width: 20%; height: 15%;
                z-index: 10;
                cursor: default;
            "></div>

        </div>
    </div>
</div>
<?php endif; ?>



<?php if($pertemuan->materiFiles->count() > 0): ?>
<div class="card accordion-card" id="materi-card" style="margin-bottom: var(--space-xl); cursor: default;">
    <div class="card-header d-flex justify-between align-center flex-wrap gap-sm">
        <h3 class="headline-sm" style="margin: 0;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align: middle;"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg>
            File Materi (<?php echo e($pertemuan->materiFiles->count()); ?>)
        </h3>
        <span class="badge badge-primary">Bisa dibaca langsung tanpa download</span>
    </div>
    <div class="card-body">
        <div style="display: grid; gap: 10px;">
            <?php $__currentLoopData = $pertemuan->materiFiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $file): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $fileExt = strtoupper(pathinfo($file->file_name, PATHINFO_EXTENSION) ?: 'FILE');
                $previewSrc = route('mahasiswa.materi.preview', $file) . ($fileExt === 'PDF' ? '#toolbar=0&navpanes=0' : '');
            ?>
            <div class="materi-file-row"
                 data-file-id="<?php echo e($file->id); ?>"
                 style="padding: 12px 14px; border-radius: var(--radius-sm); background: var(--surface-container-low); border: 1px solid var(--outline-variant); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div class="d-flex align-center gap-sm" style="min-width: 220px; flex: 1;">
                    <span class="badge badge-neutral" style="font-family: var(--font-mono); font-size: 10px;"><?php echo e($fileExt); ?></span>
                    <span class="body-sm fw-600" style="word-break: break-word;"><?php echo e($file->file_name); ?></span>
                </div>
                <div class="d-flex gap-xs flex-wrap">
                    <button type="button"
                            class="btn btn-primary btn-sm"
                            data-preview-url="<?php echo e($previewSrc); ?>"
                            data-file-name="<?php echo e($file->file_name); ?>"
                            data-file-ext="<?php echo e($fileExt); ?>"
                            data-file-id="<?php echo e($file->id); ?>"
                            onclick="openMateriReader(this)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Lihat Isi Langsung
                    </button>
                    <a href="<?php echo e(route('mahasiswa.materi.download', $file)); ?>"
                       class="btn btn-outline btn-sm"
                       title="Download sebagai Secure PDF · <?php echo e($file->file_name); ?>">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Download (Secure PDF)
                    </a>
                </div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        
        <div id="materi-reader-panel" class="modul-collapse" style="margin-top: 14px;">
            <div class="modul-collapse-inner">
                <div id="materi-reader-box" style="border: 1px solid var(--primary); border-radius: var(--radius-md); overflow: hidden; background: var(--surface-container-lowest);">
                    <div class="d-flex justify-between align-center flex-wrap gap-sm" style="padding: 10px 14px; background: var(--surface-container-low); border-bottom: 1px solid var(--outline-variant);">
                        <div class="d-flex align-center gap-xs">
                            <span id="reader-badge-ext" class="badge badge-primary" style="font-size: 10px;">DOC</span>
                            <strong id="reader-title" class="body-sm">Pratinjau Materi</strong>
                        </div>
                        <div class="d-flex gap-xs flex-wrap">
                            <a id="reader-tab-link" href="#" target="_blank" class="btn btn-ghost btn-sm">Buka Tab Baru</a>
                            <button type="button" class="btn btn-outline btn-sm" id="btn-reader-fullscreen" onclick="toggleReaderFullscreen()">Layar Penuh</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="closeMateriReader()">Tutup</button>
                        </div>
                    </div>
                    <iframe id="materi-reader-frame"
                            src="about:blank"
                            title="Pratinjau Isi Materi"
                            style="width: 100%; height: 680px; border: none; display: block; background: #f5f3ee;"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<?php if($pertemuan->kuis->count() > 0): ?>
<div class="card" style="margin-bottom: var(--space-xl); cursor: default; border-top: 3px solid var(--primary);">
    <div class="card-header d-flex justify-between align-center">
        <h3 class="headline-sm" style="margin: 0;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align: middle; margin-right: 4px;"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>
            Kuis Modul Ini
        </h3>
        <span class="badge badge-primary"><?php echo e($pertemuan->kuis->count()); ?> kuis</span>
    </div>
    <div class="card-body" style="display: grid; gap: var(--space-md);">
        <?php $__currentLoopData = $pertemuan->kuis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kuis): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $hasilKuis = $kuis->hasil->where('mahasiswa_id', auth()->id())->first();
            $isCompleted = $hasilKuis && $hasilKuis->isCompleted();
            $kuisKkm = $kuis->effectiveKkm();
            $lulus = $isCompleted && $hasilKuis->nilai >= $kuisKkm;
        ?>
        <div style="padding: var(--space-md); border-radius: var(--radius-sm); background: var(--surface-container-low); border: 1px solid var(--outline-variant); border-left: 4px solid <?php echo e($isCompleted ? ($lulus ? 'var(--success)' : 'var(--error)') : 'var(--primary)'); ?>; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-md);">
            <div style="flex: 1; min-width: 240px;">
                <div class="d-flex align-center gap-sm flex-wrap mb-xs">
                    <h4 class="headline-sm" style="margin: 0; font-size: 16px;"><?php echo e($kuis->judul); ?></h4>
                    <?php if($isCompleted): ?>
                        <span class="badge <?php echo e($lulus ? 'badge-success' : 'badge-danger'); ?>">
                            <?php echo e($lulus ? '✅ Lulus KKM' : '❌ Tidak Lulus KKM'); ?>

                        </span>
                    <?php elseif($kuis->isExpired()): ?>
                        <span class="badge badge-danger">Expired</span>
                    <?php else: ?>
                        <span class="badge badge-primary">Tersedia</span>
                    <?php endif; ?>
                </div>
                <?php if($kuis->deskripsi): ?>
                    <p class="body-sm text-muted mb-xs"><?php echo e($kuis->deskripsi); ?></p>
                <?php endif; ?>
                <div class="d-flex gap-sm flex-wrap align-center">
                    <span class="badge badge-neutral"><?php echo e($kuis->soal->count()); ?> soal</span>
                    <span class="badge badge-neutral"><?php echo e($kuis->durasi_menit); ?> menit</span>
                    <span class="badge badge-warning">KKM: <?php echo e($kuisKkm); ?></span>
                    <?php if($kuis->deadline): ?>
                        <span class="badge <?php echo e($kuis->isExpired() ? 'badge-danger' : 'badge-neutral'); ?>">Deadline: <?php echo e($kuis->deadline->format('d M Y H:i')); ?></span>
                    <?php endif; ?>
                    <?php if($isCompleted): ?>
                        <span class="body-sm fw-700" style="color: <?php echo e($lulus ? 'var(--success)' : 'var(--error)'); ?>;">
                            Nilai Anda: <?php echo e($hasilKuis->nilai); ?> (<?php echo e($hasilKuis->total_benar); ?>/<?php echo e($hasilKuis->max_poin); ?> benar)
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <?php if($isCompleted): ?>
                    <a href="<?php echo e(route('mahasiswa.kuis.hasil', $kuis)); ?>" class="btn btn-outline btn-sm">
                        <?php echo e($lulus ? 'Lihat Hasil' : 'Lihat Hasil & Rekomendasi'); ?>

                    </a>
                <?php elseif(!$kuis->isExpired()): ?>
                    <a href="<?php echo e(route('mahasiswa.kuis.show', $kuis)); ?>" class="btn btn-primary btn-sm">
                        Kerjakan Kuis
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php endif; ?>


<?php if($pertemuan->isTugas()): ?>
<div class="card">
    <div class="card-header">
        <h3 class="headline-sm">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align: middle;"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <?php echo e($submission ? 'Perbarui Tugas' : 'Kumpulkan Tugas'); ?>

        </h3>
    </div>
    <div class="card-body">
        <?php $isLate = $pertemuan->deadline && now()->greaterThan($pertemuan->deadline); ?>

        <?php if($isLate && !$submission): ?>
            <div class="alert alert-error mb-lg" style="margin: 0 0 var(--space-lg) 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                Deadline sudah lewat. Anda masih bisa mengumpulkan tugas, namun akan tercatat terlambat.
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo e(route('mahasiswa.tugas.submit', $pertemuan)); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label class="form-label">File Tugas <span class="required">*</span></label>
                <input type="file" name="file" class="form-file" required>
                <span class="form-text">Maks. 10MB. Format: PDF, DOC, DOCX, ZIP, RAR, JPG, PNG</span>
                <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="form-error"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan (opsional)</label>
                <textarea name="catatan" class="form-control" rows="3" placeholder="Tambahkan catatan untuk pengajar..."><?php echo e($submission->catatan ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <?php echo e($submission ? 'Perbarui Tugas' : 'Kumpulkan Tugas'); ?>

            </button>

            <?php if($submission): ?>
                <p class="body-sm text-muted mt-sm">
                    ⚠️ Mengirim ulang akan menggantikan file sebelumnya. Absensi otomatis tetap tercatat.
                </p>
            <?php else: ?>
                <p class="body-sm text-muted mt-sm">
                    💡 Mengumpulkan tugas akan otomatis mencatat kehadiran Anda.
                </p>
            <?php endif; ?>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if($pertemuan->materiFiles->count() > 0): ?>
<?php $__env->startPush('scripts'); ?>
<script>
function openMateriReader(btn) {
    const card = document.getElementById('materi-card');
    const frame = document.getElementById('materi-reader-frame');
    const titleEl = document.getElementById('reader-title');
    const badgeEl = document.getElementById('reader-badge-ext');
    const tabLink = document.getElementById('reader-tab-link');

    const url = btn.dataset.previewUrl;
    titleEl.textContent = btn.dataset.fileName;
    badgeEl.textContent = btn.dataset.fileExt;
    tabLink.href = url;
    frame.src = url;

    document.querySelectorAll('.materi-file-row').forEach(row => {
        row.style.borderColor = row.dataset.fileId === btn.dataset.fileId ? 'var(--primary)' : 'var(--outline-variant)';
    });

    card.classList.add('is-open');
    document.getElementById('materi-reader-panel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeMateriReader() {
    const card = document.getElementById('materi-card');
    const box = document.getElementById('materi-reader-box');
    const frame = document.getElementById('materi-reader-frame');

    if (document.fullscreenElement === box) {
        document.exitFullscreen().catch(() => {});
    }
    card.classList.remove('is-open');
    setTimeout(() => {
        if (!card.classList.contains('is-open')) {
            frame.src = 'about:blank';
        }
    }, 350);
}

function toggleReaderFullscreen() {
    const box = document.getElementById('materi-reader-box');
    const frame = document.getElementById('materi-reader-frame');
    const btn = document.getElementById('btn-reader-fullscreen');
    if (!document.fullscreenElement) {
        if (box.requestFullscreen) {
            box.requestFullscreen().then(() => {
                frame.style.height = 'calc(100vh - 52px)';
                btn.textContent = 'Keluar Layar Penuh';
            }).catch(() => {});
        }
    } else {
        document.exitFullscreen().catch(() => {});
    }
}

document.addEventListener('fullscreenchange', function () {
    const box = document.getElementById('materi-reader-box');
    const frame = document.getElementById('materi-reader-frame');
    const btn = document.getElementById('btn-reader-fullscreen');
    if (document.fullscreenElement !== box && frame && btn) {
        frame.style.height = '680px';
        btn.textContent = 'Layar Penuh';
    }
});
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/mahasiswa/kelas/pertemuan.blade.php ENDPATH**/ ?>