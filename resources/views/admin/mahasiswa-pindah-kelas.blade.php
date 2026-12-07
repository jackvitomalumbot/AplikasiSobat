@extends('layouts.admin')
@section('title', 'Pengajuan Pindah Kelas')

@section('content')
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Pengajuan Pindah Kelas</h1>
        <p>Kelola pengajuan pindah kelas mahasiswa atau proses pemindahan kelas langsung oleh admin</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal-target="#modal-admin-pindah-kelas">
        + Buat / Pindahkan Kelas
    </button>
</div>

{{-- Status Summary Filter Cards --}}
<div class="stats-grid mb-xl">
    <a href="{{ route('admin.mahasiswa.pindah-kelas') }}" class="stat-card" style="text-decoration:none; color:inherit; border-top:3px solid {{ !$statusFilter ? 'var(--primary)' : 'transparent' }};">
        <div class="stat-value">{{ $pendingCount + $approvedCount + $rejectedCount }}</div>
        <div class="stat-label">Semua Pengajuan</div>
    </a>
    <a href="{{ route('admin.mahasiswa.pindah-kelas', ['status' => 'pending']) }}" class="stat-card" style="text-decoration:none; color:inherit; border-top:3px solid {{ $statusFilter === 'pending' ? 'var(--warning)' : 'transparent' }};">
        <div class="stat-value" style="color:#b45309;">{{ $pendingCount }}</div>
        <div class="stat-label">Menunggu Persetujuan</div>
    </a>
    <a href="{{ route('admin.mahasiswa.pindah-kelas', ['status' => 'approved']) }}" class="stat-card" style="text-decoration:none; color:inherit; border-top:3px solid {{ $statusFilter === 'approved' ? 'var(--secondary)' : 'transparent' }};">
        <div class="stat-value" style="color:var(--secondary);">{{ $approvedCount }}</div>
        <div class="stat-label">Disetujui</div>
    </a>
    <a href="{{ route('admin.mahasiswa.pindah-kelas', ['status' => 'rejected']) }}" class="stat-card" style="text-decoration:none; color:inherit; border-top:3px solid {{ $statusFilter === 'rejected' ? 'var(--error)' : 'transparent' }};">
        <div class="stat-value" style="color:var(--error);">{{ $rejectedCount }}</div>
        <div class="stat-label">Ditolak</div>
    </a>
</div>

<div class="table-wrapper">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Mahasiswa</th>
                <th>Kelas Asal</th>
                <th>Kelas Tujuan</th>
                <th>Alasan</th>
                <th>Status</th>
                <th>Tanggal &amp; Catatan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requestsList as $idx => $req)
            <tr>
                <td>{{ $requestsList->firstItem() + $idx }}</td>
                <td>
                    <div class="fw-600 body-sm">{{ $req->mahasiswa->nama ?? '-' }}</div>
                    <div class="body-xs text-muted">{{ $req->mahasiswa->email ?? '' }}</div>
                </td>
                <td>
                    <div class="body-sm fw-600">{{ $req->kelasAsal->nama_kelas ?? '-' }}</div>
                    <div class="body-xs text-muted">{{ $req->kelasAsal->pengajar->nama ?? '' }}</div>
                </td>
                <td>
                    <div class="body-sm fw-600" style="color:var(--primary);">{{ $req->kelasTujuan->nama_kelas ?? '-' }}</div>
                    <div class="body-xs text-muted">{{ $req->kelasTujuan->pengajar->nama ?? '' }}</div>
                </td>
                <td class="body-sm" style="max-width:240px;">{{ $req->alasan }}</td>
                <td>
                    @if($req->status === 'pending')
                        <span class="badge badge-warning">Pending</span>
                    @elseif($req->status === 'approved')
                        <span class="badge badge-success">Disetujui</span>
                    @else
                        <span class="badge badge-danger">Ditolak</span>
                    @endif
                </td>
                <td class="body-xs text-muted">
                    <div>{{ $req->created_at->format('d M Y H:i') }}</div>
                    @if($req->catatan_admin)
                        <div class="mt-xs" style="color:var(--on-surface);"><em>"{{ $req->catatan_admin }}"</em></div>
                    @endif
                    @if($req->processor)
                        <div>Oleh: {{ $req->processor->nama }}</div>
                    @endif
                </td>
                <td>
                    @if($req->isPending())
                        <div class="d-flex gap-xs flex-wrap">
                            <button type="button"
                                    class="btn btn-sm"
                                    style="background:var(--success); color:#fff;"
                                    data-action="{{ route('admin.mahasiswa.pindah-kelas.approve', $req) }}"
                                    data-mode="approve"
                                    data-title="Setujui Pindah Kelas — {{ $req->mahasiswa->nama ?? '' }}"
                                    data-desc="Memindahkan dari {{ $req->kelasAsal->nama_kelas ?? '' }} ke {{ $req->kelasTujuan->nama_kelas ?? '' }}."
                                    onclick="openProcessModal(this)">
                                Setujui
                            </button>
                            <button type="button"
                                    class="btn btn-danger btn-sm"
                                    data-action="{{ route('admin.mahasiswa.pindah-kelas.reject', $req) }}"
                                    data-mode="reject"
                                    data-title="Tolak Pengajuan — {{ $req->mahasiswa->nama ?? '' }}"
                                    data-desc="Pengajuan pindah ke {{ $req->kelasTujuan->nama_kelas ?? '' }} akan ditolak."
                                    onclick="openProcessModal(this)">
                                Tolak
                            </button>
                        </div>
                    @else
                        <span class="text-muted body-xs">Selesai</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center text-muted" style="padding:var(--space-xl);">Belum ada pengajuan pindah kelas.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: var(--space-lg);">
    {{ $requestsList->withQueryString()->links() }}
</div>

{{-- Modal: Proses Setujui / Tolak Pengajuan --}}
<div class="modal-overlay" id="modal-process-pindah">
    <div class="modal">
        <div class="modal-header">
            <h3 id="process-title">Proses Pengajuan</h3>
            <button class="modal-close" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" id="form-process-pindah">
            @csrf
            <div class="modal-body">
                <p id="process-desc" class="body-sm text-muted mb-md"></p>
                <div class="form-group">
                    <label class="form-label">Catatan Admin (Opsional)</label>
                    <textarea class="form-control" name="catatan_admin" id="process-catatan" placeholder="Catatan persetujuan atau alasan penolakan..." style="min-height:80px;"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" id="process-submit-btn" class="btn btn-primary">Konfirmasi</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Buat / Pindahkan Kelas Langsung oleh Admin --}}
<div class="modal-overlay" id="modal-admin-pindah-kelas">
    <div class="modal">
        <div class="modal-header">
            <h3>Buat / Pindahkan Kelas Mahasiswa</h3>
            <button class="modal-close" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.mahasiswa.pindah-kelas.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Mahasiswa <span class="required">✱</span></label>
                    <select class="form-control" name="mahasiswa_id" id="admin-pindah-mhs" required onchange="syncMahasiswaClasses()">
                        <option value="">— Pilih Mahasiswa (Memiliki Kelas Aktif) —</option>
                        @foreach($mahasiswaWithPaidClasses as $mhs)
                            <option value="{{ $mhs->id }}">{{ $mhs->nama }} ({{ $mhs->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kelas Asal (Saat Ini) <span class="required">✱</span></label>
                    <select class="form-control" name="kelas_asal_id" id="admin-pindah-asal" required>
                        <option value="">— Pilih Mahasiswa Terlebih Dahulu —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kelas Tujuan <span class="required">✱</span></label>
                    <select class="form-control" name="kelas_tujuan_id" required>
                        <option value="">— Pilih Kelas Tujuan —</option>
                        @foreach($kelasList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->nama_kelas }} — {{ $kelas->pengajar->nama ?? '-' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Pindah Kelas <span class="required">✱</span></label>
                    <textarea class="form-control" name="alasan" placeholder="Alasan pemindahan kelas..." required style="min-height:70px;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Admin</label>
                    <input type="text" class="form-control" name="catatan_admin" placeholder="Opsional...">
                </div>
                <label class="d-flex align-center gap-sm" style="cursor:pointer;">
                    <input type="checkbox" name="langsung_setujui" value="1" checked>
                    <span class="body-sm">Langsung setujui &amp; pindahkan kepesertaan kelas sekarang</span>
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

@php
    $mhsClassesMap = $mahasiswaWithPaidClasses->mapWithKeys(function ($mhs) {
        return [
            $mhs->id => $mhs->enrollments->map(fn($e) => [
                'id' => $e->kelas_id,
                'nama' => $e->kelas->nama_kelas ?? ('Kelas #' . $e->kelas_id),
            ])->values(),
        ];
    });
@endphp

@push('scripts')
<script>
const mhsClassesMap = @json($mhsClassesMap);

function syncMahasiswaClasses() {
    const mhsId = document.getElementById('admin-pindah-mhs').value;
    const asalSelect = document.getElementById('admin-pindah-asal');
    asalSelect.innerHTML = '';

    const list = mhsClassesMap[mhsId] || [];
    if (!list.length) {
        asalSelect.innerHTML = '<option value="">— Pilih Mahasiswa Terlebih Dahulu —</option>';
        return;
    }

    list.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.nama;
        asalSelect.appendChild(opt);
    });
}

function openProcessModal(btn) {
    document.getElementById('form-process-pindah').action = btn.dataset.action;
    document.getElementById('process-title').textContent = btn.dataset.title;
    document.getElementById('process-desc').textContent = btn.dataset.desc;
    document.getElementById('process-catatan').value = '';
    const submitBtn = document.getElementById('process-submit-btn');
    if (btn.dataset.mode === 'approve') {
        submitBtn.textContent = 'Setujui & Pindahkan';
        submitBtn.className = 'btn btn-primary';
        submitBtn.style.background = 'var(--success)';
    } else {
        submitBtn.textContent = 'Tolak Pengajuan';
        submitBtn.className = 'btn btn-danger';
        submitBtn.style.background = '';
    }
    document.getElementById('modal-process-pindah').classList.add('active');
}
</script>
@endpush
@endsection
