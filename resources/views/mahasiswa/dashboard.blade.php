@extends('layouts.dashboard')
@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="page-header">
    <h1>Halo, {{ auth()->user()->nama }}! 👋</h1>
    <p>Berikut ringkasan tugas dan deadline kamu</p>
</div>

{{-- Peringatan & Rekomendasi Belajar Kuis Di Bawah KKM (Slide Down & Slide Up) --}}
@if(isset($peringatanKuis) && $peringatanKuis->isNotEmpty())
<div class="card kkm-warning-card mb-xl" style="cursor:default; border-top:4px solid var(--error);">
    <button type="button"
            class="card-header d-flex justify-between align-center flex-wrap gap-sm kkm-warning-trigger"
            aria-expanded="false"
            aria-controls="kkm-warning-panel">
        <div class="d-flex align-center gap-sm">
            <svg width="22" height="22" fill="none" stroke="var(--error)" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <div>
                <h2 class="headline-sm" style="margin:0; color:var(--error);">Peringatan: Nilai Kuis Di Bawah KKM</h2>
                <p class="body-xs text-muted" style="margin:0;">Klik untuk melihat daftar kuis di bawah KKM dan rekomendasi modul yang perlu dipelajari ulang.</p>
            </div>
        </div>
        <div class="d-flex align-center gap-sm">
            <span class="badge badge-danger">{{ $peringatanKuis->count() }} kuis belum tuntas</span>
            <span class="modul-chevron" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
            </span>
        </div>
    </button>
    <div id="kkm-warning-panel" class="modul-collapse">
        <div class="modul-collapse-inner">
            <div class="card-body" style="display:grid; gap:var(--space-md);">
                @foreach($peringatanKuis as $item)
                @php
                    $hasil = $item['hasil'];
                    $kuis = $item['kuis'];
                    $quizKkm = $item['kkm'];
                    $modulUtama = $item['modul_utama'];
                    $rekomendasiModul = $item['rekomendasi_modul'];
                @endphp
                <div style="padding:14px 16px; border-radius:var(--radius-sm); background:var(--surface-container-low); border:1px solid var(--outline-variant); border-left:4px solid var(--error);">
                    <div class="d-flex justify-between align-start flex-wrap gap-sm mb-sm">
                        <div>
                            <div class="d-flex align-center gap-xs flex-wrap">
                                <strong class="body-md">📝 {{ $kuis->judul }}</strong>
                                <span class="badge badge-danger">Nilai: {{ $hasil->nilai }} / KKM {{ $quizKkm }}</span>
                            </div>
                            <div class="body-xs text-muted mt-xs">
                                Kelas: {{ $kuis->kelas->nama_kelas }}
                                @if($modulUtama)
                                    · Modul Kuis: <strong>{{ $modulUtama->judul }}</strong>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex gap-xs flex-wrap">
                            @if($modulUtama)
                                <a href="{{ route('mahasiswa.pertemuan.show', $modulUtama) }}" class="btn btn-primary btn-sm">
                                    📖 Pelajari Ulang Modul Ini
                                </a>
                            @endif
                            <a href="{{ route('mahasiswa.kuis.hasil', $kuis) }}" class="btn btn-outline btn-sm">
                                Lihat Hasil &amp; Rekomendasi Kelas
                            </a>
                        </div>
                    </div>

                    @if(!empty($rekomendasiModul))
                    <div style="margin-top:10px; padding-top:10px; border-top:1px dashed var(--outline-variant);">
                        <div class="body-xs text-muted fw-600 mb-xs">Rekomendasi Modul Terkait untuk Dipelajari Ulang:</div>
                        <div class="d-flex flex-wrap gap-xs">
                            @foreach($rekomendasiModul as $idx => $rec)
                                <a href="{{ route('mahasiswa.pertemuan.show', $rec['pertemuan']) }}"
                                   class="timeline-file"
                                   style="text-decoration:none; background:var(--surface-container-lowest);">
                                    <span>#{{ $idx + 1 }} {{ $rec['pertemuan']->judul }}</span>
                                    <span style="color:var(--success); font-weight:700;">({{ number_format($rec['similarity'] * 100, 1) }}%)</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

{{-- Upcoming Deadlines --}}
<div class="card mb-xl" style="cursor:default;">
    <div class="card-header d-flex justify-between align-center">
        <h2 class="headline-sm">Deadline Mendatang</h2>
        <span class="badge badge-warning">{{ $deadlines->count() }} tugas</span>
    </div>
    <div class="card-body" style="padding:0;">
        @forelse($deadlines as $deadline)
        <div class="deadline-item">
            @php
                $daysLeft = now()->diffInDays($deadline->deadline, false);
                $iconClass = $daysLeft <= 2 ? 'urgent' : ($daysLeft <= 7 ? 'normal' : 'done');
            @endphp
            <div class="deadline-icon {{ $iconClass }}">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div class="deadline-content">
                <div class="deadline-title">{{ $deadline->judul }}</div>
                <div class="deadline-meta">{{ $deadline->kelas->nama_kelas }} · Deadline: {{ $deadline->deadline->format('d M Y, H:i') }}</div>
            </div>
            <div class="deadline-badge">
                @if($daysLeft <= 0)
                    <span class="badge badge-error">Overdue</span>
                @elseif($daysLeft <= 2)
                    <span class="badge badge-warning">{{ $daysLeft }} hari lagi</span>
                @else
                    <span class="badge badge-primary">{{ $daysLeft }} hari lagi</span>
                @endif
            </div>
        </div>
        @empty
        <p class="text-center text-muted" style="padding:var(--space-xl);">Tidak ada deadline mendatang. 🎉</p>
        @endforelse
    </div>
</div>

{{-- All Tasks --}}
<h2 class="headline-md mb-lg">Semua Tugas</h2>

@forelse($allTugas as $tugas)
<div class="card mb-md" style="cursor:default;">
    <div class="card-body d-flex justify-between align-center gap-md flex-wrap">
        <div style="flex:1;min-width:0;">
            <div class="d-flex align-center gap-sm mb-xs">
                <span class="badge {{ $tugas->tugasSubmissions->count() ? 'badge-success' : 'badge-warning' }}">
                    {{ $tugas->tugasSubmissions->count() ? 'Sudah Dikumpulkan' : 'Belum Dikumpulkan' }}
                </span>
            </div>
            <h3 class="headline-sm" style="font-size:16px;">{{ $tugas->judul }}</h3>
            <p class="body-sm text-muted">{{ $tugas->kelas->nama_kelas }} · Deadline: {{ $tugas->deadline?->format('d M Y, H:i') ?? '-' }}</p>
            @if($tugas->tugasSubmissions->first()?->nilai !== null)
                <p class="body-sm mt-xs"><strong>Nilai:</strong> {{ $tugas->tugasSubmissions->first()->nilai }}</p>
            @endif
        </div>
        <a href="{{ url('/mahasiswa/kelas/' . $tugas->kelas_id) }}" class="btn btn-outline btn-sm">Lihat Kelas</a>
    </div>
</div>
@empty
<div class="empty-state">
    <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <h3>Belum Ada Tugas</h3>
    <p>Bergabung dengan kelas untuk mulai menerima tugas.</p>
    <a href="{{ url('/mahasiswa/beli-kelas') }}" class="btn btn-primary">Cari Kelas</a>
</div>
@endforelse
@endsection
