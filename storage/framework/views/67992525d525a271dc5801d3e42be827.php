<?php $__env->startSection('title', 'Student Progress'); ?>

<?php $__env->startSection('content'); ?>
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Student Progress</h1>
        <p>Pantau progres belajar dan kemampuan mahasiswa dari setiap kelas yang Anda buat</p>
    </div>
    <a href="<?php echo e(url('/pengajar/kelas')); ?>" class="btn btn-outline btn-sm">Kelola Kelas Saya</a>
</div>


<div class="stats-grid mb-xl">
    <div class="stat-card">
        <div class="stat-value"><?php echo e($summary['total_kelas']); ?></div>
        <div class="stat-label">Kelas Dibuat</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e($summary['total_mahasiswa']); ?></div>
        <div class="stat-label">Mahasiswa Unik (<?php echo e($summary['total_enrollments']); ?> kepesertaan)</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e($summary['avg_progres']); ?>%</div>
        <div class="stat-label">Rata-rata Progres</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e($summary['avg_kemampuan'] !== null ? number_format($summary['avg_kemampuan'], 1) : '—'); ?></div>
        <div class="stat-label">Rata-rata Kemampuan</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--secondary);"><?php echo e($summary['tuntas']); ?></div>
        <div class="stat-label">Tuntas / Kompeten</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--error);"><?php echo e($summary['perlu_perhatian']); ?></div>
        <div class="stat-label">Perlu Bimbingan (&lt; KKM)</div>
    </div>
</div>


<?php if($kelasSummaries->isNotEmpty()): ?>
<div class="mb-xl">
    <h2 class="headline-md mb-md">Ringkasan Progres Per Kelas</h2>
    <div class="grid grid-3">
        <?php $__currentLoopData = $kelasSummaries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $kelasItem = $item['kelas'];
            $isSelected = (string) $selectedKelasId === (string) $kelasItem->id;
        ?>
        <div class="card" style="cursor:default; border-top:3px solid <?php echo e($item['perlu_perhatian'] > 0 ? 'var(--error)' : ($isSelected ? 'var(--primary)' : 'var(--secondary)')); ?>;">
            <div class="card-body">
                <div class="d-flex justify-between align-start gap-sm mb-xs">
                    <h3 class="headline-sm" style="margin:0;"><?php echo e($kelasItem->nama_kelas); ?></h3>
                    <span class="badge <?php echo e($kelasItem->is_active ? 'badge-success' : 'badge-neutral'); ?>">
                        <?php echo e($kelasItem->is_active ? 'Aktif' : 'Nonaktif'); ?>

                    </span>
                </div>
                <div class="body-xs text-muted mb-md">
                    <?php echo e($item['jumlah_mahasiswa']); ?> mahasiswa · <?php echo e($item['total_pertemuan']); ?> modul · <?php echo e($item['total_tugas']); ?> tugas · <?php echo e($item['total_kuis']); ?> kuis
                </div>

                <div class="progress-label">
                    <span>Rata-rata Progres</span>
                    <span><?php echo e($item['avg_progres']); ?>%</span>
                </div>
                <div class="progress mb-md">
                    <div class="progress-bar" style="width: <?php echo e($item['avg_progres']); ?>%;"></div>
                </div>

                <div class="d-flex justify-between align-center flex-wrap gap-xs mb-md">
                    <span class="body-xs text-muted">
                        Rata-rata Nilai: <strong><?php echo e($item['avg_kemampuan'] !== null ? number_format($item['avg_kemampuan'], 1) : '—'); ?></strong>
                    </span>
                    <div class="d-flex gap-xs">
                        <?php if($item['tuntas'] > 0): ?>
                            <span class="badge badge-success" style="font-size:10px;"><?php echo e($item['tuntas']); ?> tuntas</span>
                        <?php endif; ?>
                        <?php if($item['perlu_perhatian'] > 0): ?>
                            <span class="badge badge-danger" style="font-size:10px;"><?php echo e($item['perlu_perhatian']); ?> &lt; KKM</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex gap-xs flex-wrap">
                    <a href="<?php echo e(route('pengajar.progress.index', ['kelas_id' => $kelasItem->id])); ?>"
                       class="btn <?php echo e($isSelected ? 'btn-primary' : 'btn-outline'); ?> btn-sm">
                        <?php echo e($isSelected ? 'Sedang Difilter' : 'Lihat Mahasiswa'); ?>

                    </a>
                    <a href="<?php echo e(route('pengajar.kelas.show', $kelasItem)); ?>" class="btn btn-ghost btn-sm">Buka Kelas</a>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php endif; ?>


<div class="card mb-lg" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center flex-wrap gap-sm">
        <h2 class="headline-sm" style="margin:0;">Daftar Kemampuan Mahasiswa (<?php echo e($progressRows->count()); ?>)</h2>
        <?php if($selectedKelasId || $search !== '' || $selectedStatus): ?>
            <a href="<?php echo e(route('pengajar.progress.index')); ?>" class="btn btn-ghost btn-sm">Reset Semua Filter</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="GET" action="<?php echo e(route('pengajar.progress.index')); ?>" class="d-flex gap-sm flex-wrap align-center mb-lg">
            <select class="form-control" name="kelas_id" style="flex:1; min-width:200px;">
                <option value="">-- Semua Kelas yang Dibuat --</option>
                <?php $__currentLoopData = $kelasList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kelasOpt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($kelasOpt->id); ?>" <?php echo e((string) $selectedKelasId === (string) $kelasOpt->id ? 'selected' : ''); ?>>
                        <?php echo e($kelasOpt->nama_kelas); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select class="form-control" name="status" style="min-width:190px; max-width:240px;">
                <option value="">-- Semua Status --</option>
                <option value="perlu_perhatian" <?php echo e($selectedStatus === 'perlu_perhatian' ? 'selected' : ''); ?>>Perlu Bimbingan (&lt; KKM)</option>
                <option value="berjalan" <?php echo e($selectedStatus === 'berjalan' ? 'selected' : ''); ?>>Dalam Progres</option>
                <option value="tuntas" <?php echo e($selectedStatus === 'tuntas' ? 'selected' : ''); ?>>Tuntas / Kompeten</option>
                <option value="belum_mulai" <?php echo e($selectedStatus === 'belum_mulai' ? 'selected' : ''); ?>>Belum Mulai</option>
            </select>
            <input type="text" class="form-control" name="search" value="<?php echo e($search); ?>" placeholder="Cari nama mahasiswa / email..." style="flex:1; min-width:220px;">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>

        <?php if($progressRows->isNotEmpty()): ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Kelas</th>
                        <th style="min-width:150px;">Progres Aktivitas</th>
                        <th>Kuis &amp; KKM</th>
                        <th>Tugas</th>
                        <th>Kehadiran</th>
                        <th>Skor Kemampuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $progressRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $mhs = $row['mahasiswa'];
                        $kelasRow = $row['kelas'];
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-center gap-sm">
                                <img src="<?php echo e($mhs->foto_profile ? asset($mhs->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($mhs->nama).'&size=36&background=cce5ff&color=004b73'); ?>"
                                     alt="" class="avatar" style="width:34px; height:34px;">
                                <div>
                                    <div class="fw-600 body-sm"><?php echo e($mhs->nama); ?></div>
                                    <div class="body-xs text-muted"><?php echo e($mhs->email); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="<?php echo e(route('pengajar.kelas.show', $kelasRow)); ?>" class="body-sm fw-600" style="text-decoration:none; color:var(--primary);">
                                <?php echo e($kelasRow->nama_kelas); ?>

                            </a>
                        </td>
                        <td>
                            <div class="progress-label">
                                <span><?php echo e($row['selesai_komponen']); ?>/<?php echo e($row['total_komponen']); ?></span>
                                <span><?php echo e($row['progres_persen']); ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo e($row['progres_persen']); ?>%; background: <?php echo e($row['progres_persen'] >= 80 ? 'var(--secondary)' : 'var(--primary)'); ?>;"></div>
                            </div>
                        </td>
                        <td class="body-xs">
                            <div><strong><?php echo e($row['kuis_selesai_count']); ?>/<?php echo e($row['total_kuis']); ?></strong> selesai</div>
                            <?php if($row['kuis_selesai_count'] > 0): ?>
                                <div class="text-muted">
                                    Rata: <strong><?php echo e($row['avg_kuis'] !== null ? number_format($row['avg_kuis'], 1) : '-'); ?></strong>
                                    <?php if($row['kuis_gagal_count'] > 0): ?>
                                        · <span style="color:var(--error); font-weight:600;"><?php echo e($row['kuis_gagal_count']); ?> &lt; KKM</span>
                                    <?php else: ?>
                                        · <span style="color:var(--secondary); font-weight:600;"><?php echo e($row['kuis_lulus_count']); ?> lulus</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="body-xs">
                            <div><strong><?php echo e($row['tugas_selesai_count']); ?>/<?php echo e($row['total_tugas']); ?></strong> kumpul</div>
                            <?php if($row['avg_tugas'] !== null): ?>
                                <div class="text-muted">Rata: <strong><?php echo e(number_format($row['avg_tugas'], 1)); ?></strong></div>
                            <?php endif; ?>
                        </td>
                        <td class="body-xs">
                            <div><strong><?php echo e($row['hadir_count']); ?>/<?php echo e($row['total_pertemuan']); ?></strong> hadir</div>
                            <?php if($row['absensi_persen'] !== null): ?>
                                <div class="text-muted"><?php echo e(number_format($row['absensi_persen'], 0)); ?>%</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['skor_kemampuan'] !== null): ?>
                                <strong class="headline-sm" style="font-size:1rem; color:<?php echo e($row['skor_kemampuan'] >= 75 ? 'var(--secondary)' : 'var(--error)'); ?>;">
                                    <?php echo e(number_format($row['skor_kemampuan'], 1)); ?>

                                </strong>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo e($row['badge_class']); ?>"><?php echo e($row['status_label']); ?></span>
                        </td>
                        <td>
                            <a href="<?php echo e(route('pengajar.progress.show', [$kelasRow, $mhs])); ?>" class="btn btn-outline btn-sm">
                                Detail Progres
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <h3>Belum Ada Data Progres</h3>
            <p>
                <?php if($kelasList->isEmpty()): ?>
                    Anda belum membuat kelas. Buat kelas terlebih dahulu untuk memantau kemampuan mahasiswa.
                <?php elseif($selectedKelasId || $search !== '' || $selectedStatus): ?>
                    Tidak ada mahasiswa yang sesuai dengan filter yang dipilih.
                <?php else: ?>
                    Belum ada mahasiswa yang terdaftar aktif pada kelas-kelas Anda.
                <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/pengajar/progress/index.blade.php ENDPATH**/ ?>