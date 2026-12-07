@extends('layouts.admin')
@section('title', 'Riwayat Kelas Mahasiswa')

@section('content')
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Riwayat Kelas Mahasiswa</h1>
        <p>Klik nama mahasiswa untuk melihat riwayat kelas yang diikuti dengan animasi Slide Down &amp; Slide Up</p>
    </div>
    <div class="d-flex gap-sm flex-wrap">
        <a href="{{ route('admin.mahasiswa') }}" class="btn btn-outline btn-sm">Data Mahasiswa</a>
        <a href="{{ route('admin.mahasiswa.pindah-kelas') }}" class="btn btn-primary btn-sm">Pengajuan Pindah Kelas</a>
    </div>
</div>

<div class="search-bar mb-lg">
    <form method="GET" action="{{ route('admin.mahasiswa.riwayat-kelas') }}" style="display:flex; gap:var(--space-sm); flex-wrap:wrap; flex:1;">
        <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, NIM, atau universitas..." style="flex:1; min-width:220px;">
        <select class="form-control" name="kelas_id" style="min-width:220px; max-width:300px;">
            <option value="">-- Semua Kelas --</option>
            @foreach($kelasList as $kelas)
                <option value="{{ $kelas->id }}" {{ (string) request('kelas_id') === (string) $kelas->id ? 'selected' : '' }}>
                    {{ $kelas->nama_kelas }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Cari</button>
        @if(request('search') || request('kelas_id') || request('mahasiswa_id'))
            <a href="{{ route('admin.mahasiswa.riwayat-kelas') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>
</div>

@php
    $autoExpandSingle = $mahasiswaList->count() === 1 || request()->filled('mahasiswa_id');
@endphp

@forelse($mahasiswaList as $mhs)
<div class="card accordion-card mb-md {{ $autoExpandSingle ? 'is-open' : '' }}" style="cursor:default; border-left:4px solid var(--primary);">
    <button type="button"
            class="card-header d-flex justify-between align-center flex-wrap gap-sm accordion-trigger"
            aria-expanded="{{ $autoExpandSingle ? 'true' : 'false' }}"
            aria-controls="riwayat-panel-{{ $mhs->id }}"
            style="width:100%; border:none; background:transparent; text-align:left; font-family:inherit; color:inherit; cursor:pointer;">
        <div class="d-flex align-center gap-md" style="flex:1; min-width:220px;">
            <img src="{{ $mhs->foto_profile ? asset($mhs->foto_profile) : 'https://ui-avatars.com/api/?name='.urlencode($mhs->nama).'&size=44&background=cce5ff&color=004b73' }}"
                 alt="" class="avatar" style="width:40px; height:40px;">
            <div>
                <div class="fw-600 body-md">{{ $mhs->nama }}</div>
                <div class="body-xs text-muted">
                    {{ $mhs->email }}
                    @if($mhs->mahasiswaDetail)
                        · NIM: {{ $mhs->mahasiswaDetail->nim }} · {{ $mhs->mahasiswaDetail->universitas }}
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex align-center gap-sm">
            <span class="badge badge-success">{{ $mhs->paid_classes_count }} kelas aktif</span>
            <span class="badge badge-neutral">{{ $mhs->enrollments->count() }} total riwayat</span>
            <span class="modul-chevron" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
            </span>
        </div>
    </button>

    <div id="riwayat-panel-{{ $mhs->id }}" class="modul-collapse">
        <div class="modul-collapse-inner">
            <div class="card-body" style="border-top:1px solid rgba(0,0,0,0.06);">
                @if($mhs->enrollments->isNotEmpty())
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kelas</th>
                                <th>Pengajar</th>
                                <th>Status Pembayaran</th>
                                <th>Kode / ID Transaksi</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mhs->enrollments as $enr)
                            <tr>
                                <td><strong>{{ $enr->kelas->nama_kelas ?? '-' }}</strong></td>
                                <td class="body-sm text-muted">{{ $enr->kelas->pengajar->nama ?? '-' }}</td>
                                <td>
                                    @if($enr->payment_status === 'paid')
                                        <span class="badge badge-success">Lunas / Aktif</span>
                                    @elseif($enr->payment_status === 'pending')
                                        <span class="badge badge-warning">Pending</span>
                                    @else
                                        <span class="badge badge-danger">{{ ucfirst($enr->payment_status) }}</span>
                                    @endif
                                </td>
                                <td class="body-xs" style="font-family:var(--font-mono);">{{ $enr->payment_id ?? '-' }}</td>
                                <td class="body-sm text-muted">{{ ($enr->paid_at ?? $enr->created_at)?->format('d M Y H:i') }}</td>
                                <td>
                                    @if($enr->payment_status === 'paid' && $enr->kelas)
                                        <button type="button"
                                                class="btn btn-outline btn-sm"
                                                data-mhs-id="{{ $mhs->id }}"
                                                data-mhs-nama="{{ $mhs->nama }}"
                                                data-kelas-id="{{ $enr->kelas_id }}"
                                                data-kelas-nama="{{ $enr->kelas->nama_kelas }}"
                                                onclick="openQuickTransferModal(this)">
                                            Pindahkan Kelas
                                        </button>
                                    @else
                                        <span class="text-muted body-xs">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <p class="text-muted body-sm" style="margin:0;">Mahasiswa ini belum pernah mendaftar ke kelas mana pun.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@empty
<div class="empty-state">
    <h3>Belum Ada Data Mahasiswa</h3>
    <p>Tidak ditemukan data mahasiswa sesuai filter pencarian.</p>
</div>
@endforelse

<div style="margin-top: var(--space-lg);">
    {{ $mahasiswaList->withQueryString()->links() }}
</div>

{{-- Modal: Pindahkan Kelas Cepat dari Riwayat --}}
<div class="modal-overlay" id="modal-quick-transfer">
    <div class="modal">
        <div class="modal-header">
            <h3>Pindahkan Kelas Mahasiswa</h3>
            <button class="modal-close" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.mahasiswa.pindah-kelas.store') }}">
            @csrf
            <input type="hidden" name="mahasiswa_id" id="qt-mhs-id">
            <input type="hidden" name="kelas_asal_id" id="qt-kelas-asal-id">
            <input type="hidden" name="langsung_setujui" value="1">
            <div class="modal-body">
                <div class="alert mb-md" style="background:var(--surface-container-low); padding:10px 14px; border-radius:var(--radius-sm);">
                    Memindahkan <strong id="qt-mhs-nama"></strong> dari kelas <strong id="qt-kelas-asal-nama"></strong>.
                </div>
                <div class="form-group">
                    <label class="form-label">Kelas Tujuan <span class="required">✱</span></label>
                    <select class="form-control" name="kelas_tujuan_id" id="qt-kelas-tujuan" required>
                        <option value="">— Pilih Kelas Tujuan —</option>
                        @foreach($kelasList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->nama_kelas }} ({{ $kelas->pengajar->nama ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Pindah Kelas <span class="required">✱</span></label>
                    <textarea class="form-control" name="alasan" placeholder="Contoh: Penyesuaian jadwal / kendala kelas" required style="min-height:80px;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Admin</label>
                    <input type="text" class="form-control" name="catatan_admin" placeholder="Opsional...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Proses Pindah Kelas</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openQuickTransferModal(btn) {
    document.getElementById('qt-mhs-id').value = btn.dataset.mhsId;
    document.getElementById('qt-mhs-nama').textContent = btn.dataset.mhsNama;
    document.getElementById('qt-kelas-asal-id').value = btn.dataset.kelasId;
    document.getElementById('qt-kelas-asal-nama').textContent = btn.dataset.kelasNama;
    const select = document.getElementById('qt-kelas-tujuan');
    select.value = '';
    Array.from(select.options).forEach(opt => {
        opt.disabled = (opt.value && opt.value === btn.dataset.kelasId);
    });
    document.getElementById('modal-quick-transfer').classList.add('active');
}
</script>
@endpush
@endsection
