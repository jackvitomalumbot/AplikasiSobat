@extends('layouts.dashboard')
@section('title', 'Detail Progres — ' . $mahasiswa->nama)

@section('content')
<div class="mb-lg">
    <div class="d-flex align-center gap-md flex-wrap mb-sm">
        <a href="{{ route('pengajar.progress.index', ['kelas_id' => $kelas->id]) }}" class="body-sm text-muted d-inline-flex align-center gap-xs" style="text-decoration:none;">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali ke Student Progress
        </a>
        <span class="text-muted">·</span>
        <a href="{{ route('pengajar.kelas.show', $kelas) }}" class="body-sm text-muted d-inline-flex align-center gap-xs" style="text-decoration:none;">
            Kelas: {{ $kelas->nama_kelas }}
        </a>
    </div>

    {{-- Student Header Card --}}
    <div class="card" style="cursor:default; border-top:4px solid var(--primary);">
        <div class="card-body d-flex justify-between align-center flex-wrap gap-md">
            <div class="d-flex align-center gap-md">
                <img src="{{ $mahasiswa->foto_profile ? asset($mahasiswa->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($mahasiswa->nama).'&size=64&background=cce5ff&color=004b73' }}"
                     alt="" class="avatar" style="width:60px; height:60px;">
                <div>
                    <h1 class="headline-md" style="margin:0;">{{ $mahasiswa->nama }}</h1>
                    <div class="body-sm text-muted">{{ $mahasiswa->email }}</div>
                    @if($mahasiswa->mahasiswaDetail)
                        <div class="body-xs text-muted mt-xs">
                            {{ $mahasiswa->mahasiswaDetail->universitas ?? '-' }}
                            @if($mahasiswa->mahasiswaDetail->nim)
                                · NIM: {{ $mahasiswa->mahasiswaDetail->nim }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div class="d-flex align-center gap-sm flex-wrap">
                <span class="badge badge-primary">{{ $kelas->nama_kelas }}</span>
                <span class="badge {{ $progress['badge_class'] }}">{{ $progress['status_label'] }}</span>
            </div>
        </div>
    </div>
</div>

{{-- Competency Stats --}}
<div class="stats-grid mb-xl">
    <div class="stat-card">
        <div class="stat-value" style="color:{{ $progress['skor_kemampuan'] !== null && $progress['skor_kemampuan'] >= 75 ? 'var(--secondary)' : ($progress['skor_kemampuan'] !== null ? 'var(--error)' : 'var(--on-surface)') }};">
            {{ $progress['skor_kemampuan'] !== null ? number_format($progress['skor_kemampuan'], 1) : '—' }}
        </div>
        <div class="stat-label">Skor Kemampuan Gabungan</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $progress['progres_persen'] }}%</div>
        <div class="stat-label">Progres ({{ $progress['selesai_komponen'] }}/{{ $progress['total_komponen'] }})</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $progress['kuis_lulus_count'] }}/{{ $progress['total_kuis'] }}</div>
        <div class="stat-label">Kuis Lulus KKM</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $progress['avg_kuis'] !== null ? number_format($progress['avg_kuis'], 1) : '—' }}</div>
        <div class="stat-label">Rata-rata Nilai Kuis</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $progress['tugas_selesai_count'] }}/{{ $progress['total_tugas'] }}</div>
        <div class="stat-label">Tugas (Rata: {{ $progress['avg_tugas'] !== null ? number_format($progress['avg_tugas'], 1) : '—' }})</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $progress['hadir_count'] }}/{{ $progress['total_pertemuan'] }}</div>
        <div class="stat-label">Kehadiran ({{ $progress['absensi_persen'] !== null ? number_format($progress['absensi_persen'], 0) . '%' : '—' }})</div>
    </div>
</div>

{{-- Alert if there are quizzes below KKM --}}
@php $failedQuizzes = $progress['kuis_details']->where('lulus_kkm', false); @endphp
@if($failedQuizzes->isNotEmpty())
<div class="alert alert-error mb-xl">
    <strong>Perhatian Kemampuan Kuis:</strong> Mahasiswa ini memiliki {{ $failedQuizzes->count() }} kuis dengan nilai di bawah KKM:
    <ul style="margin:6px 0 0 18px;">
        @foreach($failedQuizzes as $fq)
            <li>
                <strong>{{ $fq['kuis']->judul }}</strong> — Nilai: {{ $fq['nilai'] }} (KKM: {{ $fq['kkm'] }})
                @if($fq['kuis']->pertemuan)
                    · Modul: {{ $fq['kuis']->pertemuan->judul }}
                @endif
            </li>
        @endforeach
    </ul>
</div>
@endif

{{-- 1. Quiz & KKM Breakdown --}}
<div class="card mb-xl" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center">
        <h2 class="headline-sm" style="margin:0;">Evaluasi Kuis &amp; Pencapaian KKM</h2>
        <span class="badge badge-primary">{{ $progress['total_kuis'] }} kuis aktif</span>
    </div>
    <div class="card-body">
        @if($progress['kuis_details']->isNotEmpty())
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul Kuis</th>
                        <th>Modul Pembelajaran</th>
                        <th>KKM</th>
                        <th>Benar / Soal</th>
                        <th>Nilai</th>
                        <th>Status KKM</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($progress['kuis_details'] as $kd)
                    @php
                        $kuisItem = $kd['kuis'];
                        $hasilItem = $kd['hasil'];
                    @endphp
                    <tr>
                        <td><strong>{{ $kuisItem->judul }}</strong></td>
                        <td class="body-sm text-muted">{{ $kuisItem->pertemuan?->judul ?? 'Umum (Tanpa Modul)' }}</td>
                        <td><span class="badge badge-warning">KKM {{ $kd['kkm'] }}</span></td>
                        <td>
                            @if($kd['completed'])
                                <strong>{{ $hasilItem->total_benar }}</strong> / {{ $hasilItem->max_poin }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($kd['nilai'] !== null)
                                <strong style="color:{{ $kd['lulus_kkm'] ? 'var(--secondary)' : 'var(--error)' }};">
                                    {{ number_format($kd['nilai'], 1) }}
                                </strong>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if(!$kd['completed'])
                                <span class="badge badge-neutral">{{ $hasilItem ? 'Belum Selesai' : 'Belum Dikerjakan' }}</span>
                            @elseif($kd['lulus_kkm'])
                                <span class="badge badge-success">✅ Lulus KKM</span>
                            @else
                                <span class="badge badge-danger">❌ Di Bawah KKM</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('pengajar.kuis.show', $kuisItem) }}" class="btn btn-outline btn-sm">Detail Kuis</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
            <p class="text-muted body-sm" style="margin:0;">Belum ada kuis aktif pada kelas ini.</p>
        @endif
    </div>
</div>

{{-- 2. Assignments Breakdown --}}
<div class="card mb-xl" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center">
        <h2 class="headline-sm" style="margin:0;">Pengumpulan &amp; Nilai Tugas</h2>
        <span class="badge badge-primary">{{ $progress['total_tugas'] }} tugas</span>
    </div>
    <div class="card-body">
        @if($progress['tugas_details']->isNotEmpty())
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul Tugas</th>
                        <th>Deadline</th>
                        <th>Status Pengumpulan</th>
                        <th>Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($progress['tugas_details'] as $td)
                    @php $tugasItem = $td['pertemuan']; @endphp
                    <tr>
                        <td><strong>{{ $tugasItem->judul }}</strong></td>
                        <td class="body-sm text-muted">{{ $tugasItem->deadline?->format('d M Y H:i') ?? '-' }}</td>
                        <td>
                            @if($td['submitted'])
                                <span class="badge badge-success">Sudah Dikumpulkan</span>
                            @else
                                <span class="badge badge-danger">Belum Dikumpulkan</span>
                            @endif
                        </td>
                        <td>
                            @if($td['nilai'] !== null)
                                <strong style="color:{{ $td['nilai'] >= 75 ? 'var(--secondary)' : 'var(--error)' }};">
                                    {{ number_format($td['nilai'], 1) }}
                                </strong>
                            @else
                                <span class="text-muted">{{ $td['submitted'] ? 'Belum Dinilai' : '-' }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('pengajar.pertemuan.show', $tugasItem) }}" class="btn btn-outline btn-sm">Lihat Tugas</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
            <p class="text-muted body-sm" style="margin:0;">Belum ada tugas pada kelas ini.</p>
        @endif
    </div>
</div>

{{-- 3. Attendance Breakdown --}}
<div class="card" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center">
        <h2 class="headline-sm" style="margin:0;">Rekap Kehadiran Modul Pertemuan</h2>
        <span class="badge badge-primary">{{ $progress['total_pertemuan'] }} pertemuan</span>
    </div>
    <div class="card-body">
        @if($progress['absensi_details']->isNotEmpty())
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Modul Pertemuan</th>
                        <th>Status Kehadiran</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($progress['absensi_details'] as $ad)
                    @php
                        $pertemuanItem = $ad['pertemuan'];
                        $st = $ad['status'];
                    @endphp
                    <tr>
                        <td class="body-sm">{{ $pertemuanItem->tanggal->format('d M Y') }}</td>
                        <td><strong>{{ $pertemuanItem->judul }}</strong></td>
                        <td>
                            @if($st === 'hadir')
                                <span class="badge badge-success">Hadir</span>
                            @elseif($st === 'izin')
                                <span class="badge badge-warning">Izin</span>
                            @elseif($st === 'tidak_hadir')
                                <span class="badge badge-danger">Tidak Hadir</span>
                            @else
                                <span class="badge badge-neutral">Belum Diabsen</span>
                            @endif
                        </td>
                        <td class="body-sm text-muted">{{ $ad['keterangan'] ?? '-' }}</td>
                        <td>
                            <a href="{{ route('pengajar.pertemuan.show', $pertemuanItem) }}" class="btn btn-outline btn-sm">Buka Modul</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
            <p class="text-muted body-sm" style="margin:0;">Belum ada modul pertemuan pada kelas ini.</p>
        @endif
    </div>
</div>
@endsection
