@extends('layouts.dashboard')
@section('title', 'Student Progress')

@section('content')
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Student Progress</h1>
        <p>Pantau progres belajar dan kemampuan mahasiswa dari setiap kelas yang Anda buat</p>
    </div>
    <a href="{{ url('/pengajar/kelas') }}" class="btn btn-outline btn-sm">Kelola Kelas Saya</a>
</div>

{{-- Global Summary Stats --}}
<div class="stats-grid mb-xl">
    <div class="stat-card">
        <div class="stat-value">{{ $summary['total_kelas'] }}</div>
        <div class="stat-label">Kelas Dibuat</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $summary['total_mahasiswa'] }}</div>
        <div class="stat-label">Mahasiswa Unik ({{ $summary['total_enrollments'] }} kepesertaan)</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $summary['avg_progres'] }}%</div>
        <div class="stat-label">Rata-rata Progres</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $summary['avg_kemampuan'] !== null ? number_format($summary['avg_kemampuan'], 1) : '—' }}</div>
        <div class="stat-label">Rata-rata Kemampuan</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--secondary);">{{ $summary['tuntas'] }}</div>
        <div class="stat-label">Tuntas / Kompeten</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--error);">{{ $summary['perlu_perhatian'] }}</div>
        <div class="stat-label">Perlu Bimbingan (&lt; KKM)</div>
    </div>
</div>

{{-- Per-Class Progress Overview --}}
@if($kelasSummaries->isNotEmpty())
<div class="mb-xl">
    <h2 class="headline-md mb-md">Ringkasan Progres Per Kelas</h2>
    <div class="grid grid-3">
        @foreach($kelasSummaries as $item)
        @php
            $kelasItem = $item['kelas'];
            $isSelected = (string) $selectedKelasId === (string) $kelasItem->id;
        @endphp
        <div class="card" style="cursor:default; border-top:3px solid {{ $item['perlu_perhatian'] > 0 ? 'var(--error)' : ($isSelected ? 'var(--primary)' : 'var(--secondary)') }};">
            <div class="card-body">
                <div class="d-flex justify-between align-start gap-sm mb-xs">
                    <h3 class="headline-sm" style="margin:0;">{{ $kelasItem->nama_kelas }}</h3>
                    <span class="badge {{ $kelasItem->is_active ? 'badge-success' : 'badge-neutral' }}">
                        {{ $kelasItem->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="body-xs text-muted mb-md">
                    {{ $item['jumlah_mahasiswa'] }} mahasiswa · {{ $item['total_pertemuan'] }} modul · {{ $item['total_tugas'] }} tugas · {{ $item['total_kuis'] }} kuis
                </div>

                <div class="progress-label">
                    <span>Rata-rata Progres</span>
                    <span>{{ $item['avg_progres'] }}%</span>
                </div>
                <div class="progress mb-md">
                    <div class="progress-bar" style="width: {{ $item['avg_progres'] }}%;"></div>
                </div>

                <div class="d-flex justify-between align-center flex-wrap gap-xs mb-md">
                    <span class="body-xs text-muted">
                        Rata-rata Nilai: <strong>{{ $item['avg_kemampuan'] !== null ? number_format($item['avg_kemampuan'], 1) : '—' }}</strong>
                    </span>
                    <div class="d-flex gap-xs">
                        @if($item['tuntas'] > 0)
                            <span class="badge badge-success" style="font-size:10px;">{{ $item['tuntas'] }} tuntas</span>
                        @endif
                        @if($item['perlu_perhatian'] > 0)
                            <span class="badge badge-danger" style="font-size:10px;">{{ $item['perlu_perhatian'] }} &lt; KKM</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex gap-xs flex-wrap">
                    <a href="{{ route('pengajar.progress.index', ['kelas_id' => $kelasItem->id]) }}"
                       class="btn {{ $isSelected ? 'btn-primary' : 'btn-outline' }} btn-sm">
                        {{ $isSelected ? 'Sedang Difilter' : 'Lihat Mahasiswa' }}
                    </a>
                    <a href="{{ route('pengajar.kelas.show', $kelasItem) }}" class="btn btn-ghost btn-sm">Buka Kelas</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Filter Bar & Detail Table --}}
<div class="card mb-lg" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center flex-wrap gap-sm">
        <h2 class="headline-sm" style="margin:0;">Daftar Kemampuan Mahasiswa ({{ $progressRows->count() }})</h2>
        @if($selectedKelasId || $search !== '' || $selectedStatus)
            <a href="{{ route('pengajar.progress.index') }}" class="btn btn-ghost btn-sm">Reset Semua Filter</a>
        @endif
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('pengajar.progress.index') }}" class="d-flex gap-sm flex-wrap align-center mb-lg">
            <select class="form-control" name="kelas_id" style="flex:1; min-width:200px;">
                <option value="">-- Semua Kelas yang Dibuat --</option>
                @foreach($kelasList as $kelasOpt)
                    <option value="{{ $kelasOpt->id }}" {{ (string) $selectedKelasId === (string) $kelasOpt->id ? 'selected' : '' }}>
                        {{ $kelasOpt->nama_kelas }}
                    </option>
                @endforeach
            </select>
            <select class="form-control" name="status" style="min-width:190px; max-width:240px;">
                <option value="">-- Semua Status --</option>
                <option value="perlu_perhatian" {{ $selectedStatus === 'perlu_perhatian' ? 'selected' : '' }}>Perlu Bimbingan (&lt; KKM)</option>
                <option value="berjalan" {{ $selectedStatus === 'berjalan' ? 'selected' : '' }}>Dalam Progres</option>
                <option value="tuntas" {{ $selectedStatus === 'tuntas' ? 'selected' : '' }}>Tuntas / Kompeten</option>
                <option value="belum_mulai" {{ $selectedStatus === 'belum_mulai' ? 'selected' : '' }}>Belum Mulai</option>
            </select>
            <input type="text" class="form-control" name="search" value="{{ $search }}" placeholder="Cari nama mahasiswa / email..." style="flex:1; min-width:220px;">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>

        @if($progressRows->isNotEmpty())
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
                    @foreach($progressRows as $row)
                    @php
                        $mhs = $row['mahasiswa'];
                        $kelasRow = $row['kelas'];
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-center gap-sm">
                                <img src="{{ $mhs->foto_profile ? asset($mhs->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($mhs->nama).'&size=36&background=cce5ff&color=004b73' }}"
                                     alt="" class="avatar" style="width:34px; height:34px;">
                                <div>
                                    <div class="fw-600 body-sm">{{ $mhs->nama }}</div>
                                    <div class="body-xs text-muted">{{ $mhs->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('pengajar.kelas.show', $kelasRow) }}" class="body-sm fw-600" style="text-decoration:none; color:var(--primary);">
                                {{ $kelasRow->nama_kelas }}
                            </a>
                        </td>
                        <td>
                            <div class="progress-label">
                                <span>{{ $row['selesai_komponen'] }}/{{ $row['total_komponen'] }}</span>
                                <span>{{ $row['progres_persen'] }}%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: {{ $row['progres_persen'] }}%; background: {{ $row['progres_persen'] >= 80 ? 'var(--secondary)' : 'var(--primary)' }};"></div>
                            </div>
                        </td>
                        <td class="body-xs">
                            <div><strong>{{ $row['kuis_selesai_count'] }}/{{ $row['total_kuis'] }}</strong> selesai</div>
                            @if($row['kuis_selesai_count'] > 0)
                                <div class="text-muted">
                                    Rata: <strong>{{ $row['avg_kuis'] !== null ? number_format($row['avg_kuis'], 1) : '-' }}</strong>
                                    @if($row['kuis_gagal_count'] > 0)
                                        · <span style="color:var(--error); font-weight:600;">{{ $row['kuis_gagal_count'] }} &lt; KKM</span>
                                    @else
                                        · <span style="color:var(--secondary); font-weight:600;">{{ $row['kuis_lulus_count'] }} lulus</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="body-xs">
                            <div><strong>{{ $row['tugas_selesai_count'] }}/{{ $row['total_tugas'] }}</strong> kumpul</div>
                            @if($row['avg_tugas'] !== null)
                                <div class="text-muted">Rata: <strong>{{ number_format($row['avg_tugas'], 1) }}</strong></div>
                            @endif
                        </td>
                        <td class="body-xs">
                            <div><strong>{{ $row['hadir_count'] }}/{{ $row['total_pertemuan'] }}</strong> hadir</div>
                            @if($row['absensi_persen'] !== null)
                                <div class="text-muted">{{ number_format($row['absensi_persen'], 0) }}%</div>
                            @endif
                        </td>
                        <td>
                            @if($row['skor_kemampuan'] !== null)
                                <strong class="headline-sm" style="font-size:1rem; color:{{ $row['skor_kemampuan'] >= 75 ? 'var(--secondary)' : 'var(--error)' }};">
                                    {{ number_format($row['skor_kemampuan'], 1) }}
                                </strong>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $row['badge_class'] }}">{{ $row['status_label'] }}</span>
                        </td>
                        <td>
                            <a href="{{ route('pengajar.progress.show', [$kelasRow, $mhs]) }}" class="btn btn-outline btn-sm">
                                Detail Progres
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="empty-state">
            <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <h3>Belum Ada Data Progres</h3>
            <p>
                @if($kelasList->isEmpty())
                    Anda belum membuat kelas. Buat kelas terlebih dahulu untuk memantau kemampuan mahasiswa.
                @elseif($selectedKelasId || $search !== '' || $selectedStatus)
                    Tidak ada mahasiswa yang sesuai dengan filter yang dipilih.
                @else
                    Belum ada mahasiswa yang terdaftar aktif pada kelas-kelas Anda.
                @endif
            </p>
        </div>
        @endif
    </div>
</div>
@endsection
