@extends('layouts.admin')
@section('title', 'Kelas Pengajar')

@section('content')
<div class="d-flex justify-between align-center flex-wrap gap-md mb-lg">
    <div class="page-header" style="margin-bottom:0;">
        <h1>Kelas Pengajar</h1>
        <p>Kelola seluruh kelas yang dibuat pengajar — admin dapat mengedit detail kelas atau mengganti pengajar jika terjadi kendala</p>
    </div>
    <a href="{{ route('admin.pengajar') }}" class="btn btn-outline btn-sm">Data Pengajar</a>
</div>

<div class="search-bar mb-lg">
    <form method="GET" action="{{ route('admin.pengajar.kelas') }}" style="display:flex; gap:var(--space-sm); flex-wrap:wrap; flex:1;">
        <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Cari nama kelas, deskripsi, atau pengajar..." style="flex:1; min-width:220px;">
        <select class="form-control" name="pengajar_id" style="min-width:200px; max-width:260px;">
            <option value="">-- Semua Pengajar --</option>
            @foreach($pengajarList as $pgj)
                <option value="{{ $pgj->id }}" {{ (string) request('pengajar_id') === (string) $pgj->id ? 'selected' : '' }}>
                    {{ $pgj->nama }}
                </option>
            @endforeach
        </select>
        <select class="form-control" name="status" style="min-width:160px; max-width:200px;">
            <option value="">-- Semua Status --</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-primary">Cari</button>
        @if(request('search') || request('pengajar_id') || request('status'))
            <a href="{{ route('admin.pengajar.kelas') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>
</div>

<div class="table-wrapper">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nama Kelas</th>
                <th>Pengajar Pengampu</th>
                <th>Harga</th>
                <th>Statistik</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kelasList as $idx => $kelas)
            <tr>
                <td>{{ $kelasList->firstItem() + $idx }}</td>
                <td style="max-width:300px;">
                    <div class="fw-600 body-md">{{ $kelas->nama_kelas }}</div>
                    <div class="body-xs text-muted">{{ Str::limit($kelas->deskripsi, 90) }}</div>
                </td>
                <td>
                    <div class="fw-600 body-sm">{{ $kelas->pengajar->nama ?? '-' }}</div>
                    <div class="body-xs text-muted">{{ $kelas->pengajar->pengajarDetail->spesialisasi ?? ($kelas->pengajar->email ?? '') }}</div>
                </td>
                <td class="body-sm fw-600">{{ $kelas->formatted_harga }}</td>
                <td class="body-xs">
                    <div><strong>{{ $kelas->active_enrollments_count }}</strong> Mahasiswa</div>
                    <div class="text-muted">{{ $kelas->pertemuan_count }} Modul/Tugas · {{ $kelas->kuis_count }} Kuis</div>
                </td>
                <td>
                    <span class="badge {{ $kelas->is_active ? 'badge-success' : 'badge-neutral' }}">
                        {{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td>
                    <button type="button"
                            class="btn btn-primary btn-sm"
                            data-id="{{ $kelas->id }}"
                            data-nama="{{ $kelas->nama_kelas }}"
                            data-pengajar-id="{{ $kelas->pengajar_id }}"
                            data-harga="{{ (int) $kelas->harga }}"
                            data-deskripsi="{{ $kelas->deskripsi }}"
                            data-active="{{ $kelas->is_active ? '1' : '0' }}"
                            onclick="openEditKelasModal(this)">
                        Edit Kelas
                    </button>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center text-muted" style="padding:var(--space-xl);">Belum ada kelas pengajar yang ditemukan.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: var(--space-lg);">
    {{ $kelasList->withQueryString()->links() }}
</div>

{{-- Modal: Edit Kelas Pengajar (untuk kendala oleh pengajar) --}}
<div class="modal-overlay" id="modal-edit-kelas">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Kelas Pengajar</h3>
            <button class="modal-close" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" id="form-edit-kelas">
            @csrf @method('PUT')
            <div class="modal-body">
                <div class="alert mb-md" style="background:var(--surface-container-low); padding:10px 14px; border-radius:var(--radius-sm);">
                    Admin dapat memperbarui detail kelas maupun mengalihkan pengajar pengampu apabila pengajar sebelumnya berhalangan.
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Kelas <span class="required">✱</span></label>
                    <input type="text" class="form-control" name="nama_kelas" id="edit-kls-nama" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Pengajar Pengampu <span class="required">✱</span></label>
                    <select class="form-control" name="pengajar_id" id="edit-kls-pengajar" required>
                        @foreach($pengajarList as $pgj)
                            <option value="{{ $pgj->id }}">{{ $pgj->nama }} ({{ $pgj->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (Rp) <span class="required">✱</span></label>
                    <input type="number" class="form-control" name="harga" id="edit-kls-harga" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi Kelas <span class="required">✱</span></label>
                    <textarea class="form-control" name="deskripsi" id="edit-kls-deskripsi" required style="min-height:90px;"></textarea>
                </div>
                <label class="d-flex align-center gap-sm" style="cursor:pointer;">
                    <input type="checkbox" name="is_active" id="edit-kls-active" value="1">
                    <span class="body-sm">Kelas Aktif (Tampil di katalog mahasiswa)</span>
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan Kelas</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openEditKelasModal(btn) {
    document.getElementById('form-edit-kelas').action = '/admin/pengajar/kelas/' + btn.dataset.id;
    document.getElementById('edit-kls-nama').value = btn.dataset.nama || '';
    document.getElementById('edit-kls-pengajar').value = btn.dataset.pengajarId || '';
    document.getElementById('edit-kls-harga').value = btn.dataset.harga || '0';
    document.getElementById('edit-kls-deskripsi').value = btn.dataset.deskripsi || '';
    document.getElementById('edit-kls-active').checked = btn.dataset.active === '1';
    document.getElementById('modal-edit-kelas').classList.add('active');
}
</script>
@endpush
@endsection
