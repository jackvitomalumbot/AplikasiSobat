<?php $__env->startSection('title', 'Hasil Kuis — ' . $kui->judul); ?>

<?php $__env->startSection('content'); ?>
<div class="mb-lg">
    <div class="d-flex align-center gap-md flex-wrap mb-sm">
        <?php if($kui->pertemuan): ?>
            <a href="<?php echo e(route('mahasiswa.pertemuan.show', $kui->pertemuan)); ?>" class="body-sm text-muted d-inline-flex align-center gap-xs" style="text-decoration:none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Kembali ke Modul: <?php echo e($kui->pertemuan->judul); ?>

            </a>
            <span class="text-muted">·</span>
        <?php endif; ?>
        <a href="<?php echo e(route('mahasiswa.kelas.show', $kelas)); ?>" class="body-sm text-muted d-inline-flex align-center gap-xs" style="text-decoration:none;">
            <?php if(!$kui->pertemuan): ?>
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            <?php endif; ?>
            Kelas: <?php echo e($kelas->nama_kelas); ?>

        </a>
    </div>
    <h1 class="headline-lg">Hasil: <?php echo e($kui->judul); ?></h1>
</div>


<?php
    $lulus = $hasil->nilai >= $kkm;
    $scoreColor = $lulus ? 'var(--secondary)' : 'var(--error)';
?>
<div class="card mb-lg" style="cursor:default; text-align:center; border-top:4px solid <?php echo e($scoreColor); ?>;">
    <div class="card-body" style="padding:var(--space-xl);">
        
        <div style="font-size:4rem; font-weight:800; color:<?php echo e($scoreColor); ?>; line-height:1;">
            <?php echo e($hasil->nilai ?? '—'); ?>

        </div>
        <p class="text-muted mb-sm" style="font-size:var(--font-size-md);">Nilai Anda</p>

        
        <div style="display:inline-block; padding:8px 24px; border-radius:var(--radius-full); font-weight:700; font-size:var(--font-size-md); margin-bottom:var(--space-lg);
            background:<?php echo e($lulus ? '#dcfce7' : 'var(--error-container)'); ?>;
            color:<?php echo e($lulus ? '#15803d' : 'var(--on-error-container)'); ?>;">
            <?php echo e($lulus ? '✅ LULUS — KKM Tercapai' : '❌ TIDAK LULUS — KKM Belum Tercapai'); ?>

        </div>

        <p class="body-sm text-muted mb-md">KKM (Kriteria Ketuntasan Minimal): <strong><?php echo e($kkm); ?></strong></p>

        
        <div class="d-flex justify-center gap-lg flex-wrap">
            <div>
                <div class="headline-sm"><?php echo e($hasil->total_benar); ?></div>
                <div class="body-xs text-muted">Jawaban Benar</div>
            </div>
            <div>
                <div class="headline-sm"><?php echo e($hasil->max_poin - $hasil->total_benar); ?></div>
                <div class="body-xs text-muted">Jawaban Salah</div>
            </div>
            <div>
                <div class="headline-sm"><?php echo e($hasil->max_poin); ?></div>
                <div class="body-xs text-muted">Total Soal</div>
            </div>
            <?php if($hasil->waktu_mulai && $hasil->waktu_selesai): ?>
            <?php
                $detik = $hasil->waktu_mulai->diffInSeconds($hasil->waktu_selesai);
                if ($detik < 60) {
                    $waktuLabel = '< 1 menit';
                } elseif ($detik < 3600) {
                    $waktuLabel = floor($detik / 60) . ' menit';
                } else {
                    $jam = floor($detik / 3600);
                    $mnt = floor(($detik % 3600) / 60);
                    $waktuLabel = $jam . ' jam ' . ($mnt > 0 ? $mnt . ' menit' : '');
                }
            ?>
            <div>
                <div class="headline-sm"><?php echo e($waktuLabel); ?></div>
                <div class="body-xs text-muted">Waktu Pengerjaan</div>
            </div>
            <?php endif; ?>
        </div>



        <?php $hasUngradedEssay = $hasil->jawaban->contains(fn($j) => $j->soal->isEssay() && $j->is_correct === null); ?>
        <?php if($hasUngradedEssay): ?>
            <div class="mt-md" style="padding:10px 16px; border-radius:var(--radius-sm); background:var(--tertiary-container); color:var(--on-tertiary-container); display:inline-block;">
                ⏳ Beberapa soal essay belum dinilai oleh pengajar. Nilai dapat berubah setelah penilaian essay.
            </div>
        <?php endif; ?>
    </div>
</div>


<?php if(!$lulus && !empty($rekomendasi)): ?>
<div class="card mb-lg" style="cursor:default; border-top:4px solid var(--primary);">
    <div class="card-body">
        <div class="d-flex align-center gap-sm mb-md">
            <svg width="24" height="24" fill="none" stroke="var(--primary)" stroke-width="2" viewBox="0 0 24 24">
                <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <div>
                <h3 class="headline-sm" style="margin:0;">📚 Rekomendasi Materi untuk Dipelajari Ulang</h3>
                <p class="body-xs text-muted" style="margin:0;">Berdasarkan analisis <em>Content-Based Filtering</em> dengan TF-IDF dan <em>Cosine Similarity</em></p>
            </div>
        </div>

        <div style="display:grid; gap:var(--space-sm);">
        <?php $__currentLoopData = $rekomendasi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $pct = $item['similarity'] * 100;
                $barColor = $pct >= 20 ? 'var(--success)' : ($pct >= 10 ? 'var(--secondary)' : 'var(--outline)');
            ?>
            <div style="padding:12px 16px; border-radius:var(--radius-sm); background:var(--surface-container); display:flex; align-items:center; gap:var(--space-md);">
                
                <div style="min-width:32px; height:32px; border-radius:50%; background:<?php echo e($index === 0 && $pct > 0 ? 'var(--success)' : 'var(--primary)'); ?>; color:var(--on-primary); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px;">
                    <?php echo e($index + 1); ?>

                </div>

                
                <div style="flex:1; min-width:0;">
                    <div class="body-md" style="font-weight:600;"><?php echo e($item['pertemuan']->judul); ?></div>
                    <?php if($item['pertemuan']->deskripsi): ?>
                    <div class="body-xs text-muted" style="margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?php echo e(Str::limit($item['pertemuan']->deskripsi, 100)); ?>

                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top:6px; display:flex; align-items:center; gap:8px;">
                        <div style="flex:1; height:6px; background:var(--outline-variant); border-radius:3px; overflow:hidden;">
                            <div style="width:<?php echo e(min(100, $pct)); ?>%; height:100%; background:<?php echo e($barColor); ?>; border-radius:3px; transition:width 0.5s;"></div>
                        </div>
                        <span class="body-xs" style="font-weight:600; color:<?php echo e($barColor); ?>; white-space:nowrap;">
                            <?php echo e(number_format($pct, 1)); ?>% (CosSim: <?php echo e(number_format($item['similarity'], 4)); ?>)
                        </span>
                    </div>
                </div>

                
                <a href="<?php echo e(route('mahasiswa.pertemuan.show', $item['pertemuan'])); ?>" class="btn btn-sm btn-outline" style="white-space:nowrap; font-size:12px;">
                    Buka Materi
                </a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <p class="body-xs text-muted" style="margin-top:var(--space-md); margin-bottom:0;">
            💡 Skor kemiripan menunjukkan tingkat relevansi materi dengan topik kuis yang belum dikuasai. Semakin tinggi persentase, semakin relevan materi tersebut untuk dipelajari ulang.
        </p>
    </div>
</div>
<?php endif; ?>


<?php if(!$lulus && !empty($rekomendasiKelas)): ?>
<div class="card mb-lg" style="cursor:default; border-top:4px solid var(--secondary);">
    <div class="card-body">
        <div class="d-flex align-center gap-sm mb-md">
            <svg width="24" height="24" fill="none" stroke="var(--secondary)" stroke-width="2" viewBox="0 0 24 24">
                <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>
            </svg>
            <div>
                <h3 class="headline-sm" style="margin:0;">🏫 Rekomendasi Kelas Lain dengan Pelajaran Serupa</h3>
                <p class="body-xs text-muted" style="margin:0;">Kelas lain yang memiliki kesamaan materi dari topik kuis serta setiap modul dan kuisnya (TF-IDF + <em>Cosine Similarity</em>)</p>
            </div>
        </div>

        <div style="display:grid; gap:var(--space-md);">
        <?php $__currentLoopData = $rekomendasiKelas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $clsItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $recKelas = $clsItem['kelas'];
                $pctCls = $clsItem['similarity'] * 100;
                $barColorCls = $pctCls >= 20 ? 'var(--success)' : ($pctCls >= 10 ? 'var(--secondary)' : 'var(--outline)');
            ?>
            <div style="padding:14px 16px; border-radius:var(--radius-sm); background:var(--surface-container); border:1px solid var(--outline-variant);">
                <div class="d-flex justify-between align-start gap-md flex-wrap">
                    <div style="display:flex; gap:var(--space-sm); align-items:flex-start; flex:1; min-width:220px;">
                        <div style="min-width:30px; height:30px; border-radius:50%; background:<?php echo e($index === 0 ? 'var(--success)' : 'var(--secondary)'); ?>; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:13px;">
                            <?php echo e($index + 1); ?>

                        </div>
                        <div style="flex:1; min-width:0;">
                            <div class="d-flex align-center gap-xs flex-wrap">
                                <span class="body-md" style="font-weight:700;"><?php echo e($recKelas->nama_kelas); ?></span>
                                <?php if($clsItem['is_enrolled']): ?>
                                    <span class="badge badge-success" style="font-size:10px;">✓ Sudah Terdaftar</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral" style="font-size:10px;"><?php echo e($recKelas->formatted_harga); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="body-xs text-muted" style="margin-top:2px;">
                                Pengajar: <?php echo e($recKelas->pengajar->nama ?? '—'); ?> · <?php echo e($clsItem['modul_count']); ?> modul · <?php echo e($clsItem['kuis_count']); ?> kuis
                            </div>
                            <?php if($recKelas->deskripsi): ?>
                            <div class="body-xs text-muted" style="margin-top:4px;">
                                <?php echo e(Str::limit($recKelas->deskripsi, 130)); ?>

                            </div>
                            <?php endif; ?>

                            
                            <div style="margin-top:8px; display:flex; align-items:center; gap:8px;">
                                <div style="flex:1; height:6px; background:var(--outline-variant); border-radius:3px; overflow:hidden;">
                                    <div style="width:<?php echo e(min(100, $pctCls)); ?>%; height:100%; background:<?php echo e($barColorCls); ?>; border-radius:3px;"></div>
                                </div>
                                <span class="body-xs" style="font-weight:600; color:<?php echo e($barColorCls); ?>; white-space:nowrap;">
                                    <?php echo e(number_format($pctCls, 1)); ?>% (CosSim: <?php echo e(number_format($clsItem['similarity'], 4)); ?>)
                                </span>
                            </div>

                            
                            <?php if(!empty($clsItem['matched_modules'])): ?>
                            <div style="margin-top:8px; padding-top:8px; border-top:1px dashed var(--outline-variant);">
                                <div class="body-xs text-muted" style="font-weight:600; margin-bottom:4px;">Modul terkait di kelas ini:</div>
                                <div class="d-flex flex-wrap gap-xs">
                                    <?php $__currentLoopData = $clsItem['matched_modules']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="badge badge-neutral" style="font-size:11px; font-weight:500;">
                                            📖 <?php echo e($mod['pertemuan']->judul); ?> (<?php echo e(number_format($mod['similarity'] * 100, 1)); ?>%)
                                        </span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display:flex; align-items:center;">
                        <?php if($clsItem['is_enrolled']): ?>
                            <a href="<?php echo e(route('mahasiswa.kelas.show', $recKelas)); ?>" class="btn btn-sm btn-primary" style="white-space:nowrap; font-size:12px;">
                                Buka Kelas
                            </a>
                        <?php else: ?>
                            <a href="<?php echo e(route('mahasiswa.checkout', $recKelas)); ?>" class="btn btn-sm btn-outline" style="white-space:nowrap; font-size:12px;">
                                Lihat & Beli Kelas
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <p class="body-xs text-muted" style="margin-top:var(--space-md); margin-bottom:0;">
            💡 Rekomendasi kelas dihitung dari kemiripan teks kuis dan deskripsi kelas saat ini terhadap seluruh modul dan kuis pada kelas lain yang aktif.
        </p>
    </div>
</div>
<?php endif; ?>


<h2 class="headline-md mb-md">Review Jawaban</h2>

<?php $jawabanMap = $hasil->jawaban->keyBy('kuis_soal_id'); ?>

<?php $__currentLoopData = $kui->soal; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $soal): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php $jwb = $jawabanMap[$soal->id] ?? null; ?>
<div class="card mb-md" style="cursor:default; border-left:3px solid <?php echo e($jwb && $jwb->is_correct === true ? 'var(--secondary)' : ($jwb && $jwb->is_correct === false ? 'var(--error)' : 'var(--outline-variant)')); ?>;">
    <div class="card-body">
        <div class="d-flex align-center gap-sm mb-sm">
            <span class="badge <?php echo e($soal->isPilihanGanda() ? 'badge-primary' : 'badge-warning'); ?>" style="font-size:10px;">
                <?php echo e($soal->isPilihanGanda() ? 'PG' : 'Essay'); ?>

            </span>
            <strong>Soal <?php echo e($soal->nomor); ?></strong>
            <?php if($jwb): ?>
                <?php if($jwb->is_correct === true): ?>
                    <span class="badge badge-success">✓ Benar</span>
                <?php elseif($jwb->is_correct === false): ?>
                    <span class="badge badge-danger">✗ Salah</span>
                <?php else: ?>
                    <span class="badge badge-neutral">Belum dinilai</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge badge-neutral">Tidak dijawab</span>
            <?php endif; ?>
        </div>

        <p class="body-md mb-sm" style="white-space:pre-line;"><?php echo e($soal->pertanyaan); ?></p>

        <?php if($soal->isPilihanGanda()): ?>
            <?php $__currentLoopData = ['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d', 'E' => 'opsi_e']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($soal->$field): ?>
                <?php
                    $isUserAnswer = $jwb && strtoupper($jwb->jawaban) === $letter;
                    $isCorrect = strtoupper($soal->jawaban_benar) === $letter;
                ?>
                <div class="d-flex align-center gap-sm mb-xs body-sm" style="padding:6px 10px; border-radius:var(--radius-sm); <?php echo e($isCorrect ? 'background:rgba(21,128,61,0.1); color:#15803d; font-weight:600;' : ($isUserAnswer && !$isCorrect ? 'background:rgba(186,26,26,0.1); color:#ba1a1a;' : '')); ?>">
                    <strong style="min-width:20px;"><?php echo e($letter); ?>.</strong>
                    <span><?php echo e($soal->$field); ?></span>
                    <?php if($isCorrect): ?> <span style="margin-left:auto;">✓ Jawaban benar</span> <?php endif; ?>
                    <?php if($isUserAnswer && !$isCorrect): ?> <span style="margin-left:auto;">← Jawaban Anda</span> <?php endif; ?>
                    <?php if($isUserAnswer && $isCorrect): ?> <span style="margin-left:auto;">✓ Jawaban Anda</span> <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <div style="padding:10px 14px; border-radius:var(--radius-sm); background:var(--surface-container); margin-top:8px;">
                <div class="body-xs text-muted mb-xs">Jawaban Anda:</div>
                <p class="body-sm"><?php echo e($jwb->jawaban ?? '(tidak dijawab)'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/mahasiswa/kuis/hasil.blade.php ENDPATH**/ ?>