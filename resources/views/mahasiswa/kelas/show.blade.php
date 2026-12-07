@extends('layouts.dashboard')
@section('title', $kelas->nama_kelas)

@section('content')
<a href="{{ url('/mahasiswa/kelas') }}" class="body-sm text-muted d-inline-flex align-center gap-xs mb-sm" style="text-decoration:none;">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Kembali ke Kelas Saya
</a>

<div class="d-flex justify-between align-start flex-wrap gap-md mb-xl">
    <div style="flex:1;min-width:0;">
        <h1 class="headline-lg">{{ $kelas->nama_kelas }}</h1>
        <p class="text-muted mt-sm">{{ $kelas->deskripsi }}</p>
        <div class="d-flex align-center gap-sm mt-md">
            <img src="{{ $kelas->pengajar->foto_profile ? asset($kelas->pengajar->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($kelas->pengajar->nama).'&size=40&background=cce5ff&color=004b73' }}" alt="" class="avatar" style="width:36px;height:36px;">
            <div>
                <div class="body-sm fw-600">{{ $kelas->pengajar->nama }}</div>
                <div class="body-sm text-muted">Pengajar</div>
            </div>
        </div>
    </div>
</div>

{{-- Timeline --}}
<h2 class="headline-md mb-sm">Jadwal Pertemuan & Tugas</h2>
<p class="body-sm text-muted mb-lg">Klik judul pertemuan untuk membuka detail modul dan pilihan pengerjaan kuis.</p>

@if($kelas->pertemuan->count())
<ul class="timeline">
    @foreach($kelas->pertemuan as $item)
    <li class="timeline-item {{ $item->isTugas() ? 'task' : '' }} {{ isset($submissions[$item->id]) ? 'completed' : '' }}">
        {{-- Header saja (terlihat awal) — klik untuk Slide Down / Slide Up --}}
        <button type="button" class="modul-trigger" aria-expanded="false">
            <div class="modul-trigger-main">
                <div class="timeline-date">
                    {{ $item->tanggal->format('d M Y') }}
                    · <span class="badge {{ $item->isTugas() ? 'badge-warning' : 'badge-primary' }}">{{ $item->isTugas() ? 'Tugas' : 'Pertemuan' }}</span>
                    @if($item->isTugas() && isset($submissions[$item->id]))
                        <span class="badge badge-success">Dikumpulkan</span>
                    @endif
                    @if(isset($absensiMap[$item->id]))
                        @php $absensiStatus = $absensiMap[$item->id]->status; @endphp
                        @if($absensiStatus === 'hadir')
                            <span class="badge badge-success">✅ Hadir</span>
                        @elseif($absensiStatus === 'izin')
                            <span class="badge badge-warning">📝 Izin</span>
                        @else
                            <span class="badge badge-error">❌ Tidak Hadir</span>
                        @endif
                    @endif
                    @if($item->kuis->count())
                        <span class="badge badge-neutral">📝 {{ $item->kuis->count() }} Kuis</span>
                    @endif
                    @if($item->safe_meeting_url)
                        <span class="badge badge-primary">📹 {{ $item->meeting_platform }}</span>
                    @endif
                </div>
                <div class="timeline-title" style="color: var(--on-surface);">
                    {{ $item->judul }}
                </div>
            </div>
            <span class="modul-chevron" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
            </span>
        </button>

        {{-- Isi Slide Down / Slide Up --}}
        <div class="modul-collapse">
            <div class="modul-collapse-inner">
                <div class="modul-panel">
                    @if($item->deskripsi)
                        <div class="timeline-body" style="margin-top:0;">{{ $item->deskripsi }}</div>
                    @endif

                    {{-- Info Badges --}}
                    <div class="d-flex align-center gap-xs flex-wrap mt-sm">
                        @if($item->materiFiles->count())
                            <span class="badge badge-neutral body-sm">📎 {{ $item->materiFiles->count() }} file materi</span>
                        @endif
                        @if($item->youtube_url)
                            <span class="badge badge-neutral body-sm">▶ Video materi</span>
                        @endif
                        @if($item->isTugas() && $item->deadline)
                            <span class="badge {{ now()->gt($item->deadline) ? 'badge-error' : 'badge-neutral' }} body-sm">
                                ⏰ {{ $item->deadline->format('d M H:i') }}
                            </span>
                        @endif
                        @if($item->isTugas() && isset($submissions[$item->id]) && $submissions[$item->id]->nilai !== null)
                            <span class="badge badge-primary body-sm">Nilai Tugas: {{ $submissions[$item->id]->nilai }}</span>
                        @endif
                    </div>

                    {{-- Pilihan Buka Modul / Materi & Link Meeting --}}
                    <div class="d-flex align-center gap-sm flex-wrap mt-md">
                        @if($item->safe_meeting_url)
                            <a href="{{ $item->safe_meeting_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                📹 Gabung {{ $item->meeting_platform }} ↗
                            </a>
                        @endif
                        <a href="{{ url('/mahasiswa/pertemuan/' . $item->id) }}" class="btn btn-outline btn-sm">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/></svg>
                            Buka Modul & Materi
                        </a>
                    </div>

                    @if($item->materiFiles->count())
                    <div class="mt-sm d-flex flex-wrap gap-xs align-center">
                        <span class="body-xs text-muted fw-600">Baca Langsung:</span>
                        @foreach($item->materiFiles as $mFile)
                            @php
                                $mExt = strtoupper(pathinfo($mFile->file_name, PATHINFO_EXTENSION) ?: 'FILE');
                                $mPreviewUrl = route('mahasiswa.materi.preview', $mFile) . ($mExt === 'PDF' ? '#toolbar=0&navpanes=0' : '');
                            @endphp
                            <button type="button"
                                    class="btn btn-primary btn-sm"
                                    data-preview-url="{{ $mPreviewUrl }}"
                                    data-file-name="{{ $mFile->file_name }}"
                                    onclick="openKelasMateriModal(this)">
                                👁 {{ Str::limit($mFile->file_name, 34) }}
                            </button>
                        @endforeach
                    </div>
                    @endif

                    {{-- Pilihan Kuis di dalam modul pembelajaran --}}
                    @if($item->kuis->count())
                    <div class="mt-md" style="padding-top: 12px; border-top: 1px dashed var(--outline-variant); display:grid; gap:8px;">
                        <div class="body-xs text-muted fw-600">Pilihan Kuis Modul Ini:</div>
                        @foreach($item->kuis as $kuis)
                        @php
                            $hasilKuis = $kuis->hasil->where('mahasiswa_id', auth()->id())->first();
                            $isCompleted = $hasilKuis && $hasilKuis->isCompleted();
                            $kuisKkm = $kuis->effectiveKkm();
                            $lulus = $isCompleted && $hasilKuis->nilai >= $kuisKkm;
                        @endphp
                        <div style="padding:10px 14px; border-radius:var(--radius-sm); background:var(--surface-container-low); border:1px solid var(--outline-variant); border-left:3px solid {{ $isCompleted ? ($lulus ? 'var(--success)' : 'var(--error)') : 'var(--primary)' }}; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="min-width:200px; flex:1;">
                                <div class="d-flex align-center gap-xs flex-wrap">
                                    <strong class="body-sm">📝 {{ $kuis->judul }}</strong>
                                    @if($isCompleted)
                                        <span class="badge {{ $lulus ? 'badge-success' : 'badge-danger' }}" style="font-size:10px;">
                                            {{ $lulus ? '✅ Lulus KKM (' . $hasilKuis->nilai . ')' : '❌ Belum Lulus (' . $hasilKuis->nilai . ')' }}
                                        </span>
                                    @elseif($kuis->isExpired())
                                        <span class="badge badge-danger" style="font-size:10px;">Expired</span>
                                    @else
                                        <span class="badge badge-primary" style="font-size:10px;">Tersedia</span>
                                    @endif
                                </div>
                                <div class="body-xs text-muted mt-xs">
                                    {{ $kuis->soal->count() }} soal · {{ $kuis->durasi_menit }} menit · KKM {{ $kuisKkm }}
                                    @if($kuis->deadline)
                                        · Deadline: {{ $kuis->deadline->format('d M H:i') }}
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-xs flex-wrap">
                                @if($isCompleted)
                                    <a href="{{ route('mahasiswa.kuis.hasil', $kuis) }}" class="btn btn-outline btn-sm">Lihat Hasil</a>
                                @elseif(!$kuis->isExpired())
                                    <a href="{{ route('mahasiswa.kuis.show', $kuis) }}" class="btn btn-primary btn-sm">Kerjakan Kuis</a>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </li>
    @endforeach
</ul>
@else
<div class="empty-state">
    <p>Belum ada pertemuan untuk kelas ini.</p>
</div>
@endif

{{-- Fallback jika ada kuis lama yang belum ditautkan ke modul --}}
@if(isset($unassignedKuis) && $unassignedKuis->count())
<h2 class="headline-md mb-lg mt-xl">Kuis Lainnya</h2>
<div class="d-flex gap-md flex-wrap">
    @foreach($unassignedKuis as $kuis)
    @php
        $hasilKuis = $kuis->hasil->where('mahasiswa_id', auth()->id())->first();
        $isCompleted = $hasilKuis && $hasilKuis->isCompleted();
    @endphp
    <div class="card" style="flex:1; min-width:260px; max-width:380px; cursor:default; border-top:3px solid {{ $isCompleted ? 'var(--secondary)' : 'var(--primary)' }};">
        <div class="card-body">
            <div class="d-flex justify-between align-center mb-sm">
                <h4 class="headline-sm" style="margin:0;">{{ $kuis->judul }}</h4>
                @if($isCompleted)
                    <span class="badge badge-success">Selesai</span>
                @elseif($kuis->isExpired())
                    <span class="badge badge-danger">Expired</span>
                @else
                    <span class="badge badge-primary">Tersedia</span>
                @endif
            </div>
            @if($kuis->deskripsi)
                <p class="body-sm text-muted mb-sm">{{ Str::limit($kuis->deskripsi, 60) }}</p>
            @endif
            <div class="d-flex gap-sm flex-wrap mb-sm">
                <span class="badge badge-neutral">{{ $kuis->soal->count() }} soal</span>
                <span class="badge badge-neutral">{{ $kuis->durasi_menit }} mnt</span>
                <span class="badge badge-warning">KKM: {{ $kuis->effectiveKkm() }}</span>
                @if($kuis->deadline)
                    <span class="badge {{ $kuis->isExpired() ? 'badge-danger' : 'badge-warning' }}">{{ $kuis->deadline->format('d M H:i') }}</span>
                @endif
            </div>
            @if($isCompleted)
                @php $lulus = $hasilKuis->nilai >= $kuis->effectiveKkm(); @endphp
                <div class="body-sm mb-xs" style="color:{{ $lulus ? 'var(--secondary)' : 'var(--error)' }};">
                    <strong>Nilai: {{ $hasilKuis->nilai }}</strong> · {{ $hasilKuis->total_benar }}/{{ $hasilKuis->max_poin }} benar
                </div>
                <div class="mb-sm">
                    <span class="badge {{ $lulus ? 'badge-success' : 'badge-danger' }}">
                        {{ $lulus ? '✅ Lulus KKM' : '❌ Tidak Lulus KKM' }}
                    </span>
                </div>
                <a href="{{ route('mahasiswa.kuis.hasil', $kuis) }}" class="btn btn-outline btn-sm">Lihat Hasil</a>
            @elseif(!$kuis->isExpired())
                <a href="{{ route('mahasiswa.kuis.show', $kuis) }}" class="btn btn-primary btn-sm">Kerjakan Kuis</a>
            @endif
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Modal Pratinjau Isi Modul Tanpa Download --}}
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

@push('scripts')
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
@endpush
@endsection
