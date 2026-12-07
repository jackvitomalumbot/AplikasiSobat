<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Kelas;
use App\Models\MahasiswaDetail;
use App\Models\PengajarDetail;
use App\Models\PengajarUnggulan;
use App\Models\PindahKelasRequest;
use App\Models\Prestasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();
        $totalPengajar = User::where('role', 'pengajar')->count();
        $totalKelas = Kelas::count();
        $totalEnrollments = Enrollment::where('payment_status', 'paid')->count();

        return view('admin.dashboard', compact('totalMahasiswa', 'totalPengajar', 'totalKelas', 'totalEnrollments'));
    }

    public function mahasiswa(Request $request)
    {
        $query = User::where('role', 'mahasiswa')->with('mahasiswaDetail');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhereHas('mahasiswaDetail', fn($q2) => $q2->where('nim', 'like', "%{$s}%")->orWhere('universitas', 'like', "%{$s}%"));
            });
        }

        $mahasiswaList = $query->latest()->paginate(15);
        $kelasList = Kelas::with('pengajar')->orderBy('nama_kelas')->get();

        return view('admin.mahasiswa', compact('mahasiswaList', 'kelasList'));
    }

    public function pengajar(Request $request)
    {
        $query = User::where('role', 'pengajar')->with('pengajarDetail')->withCount('kelasAsTeacher');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhereHas('pengajarDetail', fn($q2) => $q2->where('spesialisasi', 'like', "%{$s}%"));
            });
        }

        $pengajarList = $query->latest()->paginate(15);

        return view('admin.pengajar', compact('pengajarList'));
    }

    public function storePengajar(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'spesialisasi' => 'nullable|string|max:255',
            'kontak' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:1000',
        ]);

        $user = User::create([
            'nama' => $request->nama,
            'email' => mb_strtolower(trim($request->email)),
            'password' => $request->password,
            'role' => 'pengajar',
            'email_verified_at' => now(),
        ]);

        PengajarDetail::create([
            'user_id' => $user->id,
            'spesialisasi' => $request->spesialisasi,
            'kontak' => $request->kontak,
            'bio' => $request->bio,
        ]);

        return back()->with('success', 'Pengajar berhasil ditambahkan.');
    }

    public function updateMahasiswa(Request $request, User $user)
    {
        if ($user->role !== 'mahasiswa') {
            abort(404);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'nim' => 'required|string|max:50',
            'universitas' => 'required|string|max:255',
            'password' => 'nullable|string|min:8',
        ]);

        $updateData = [
            'nama' => $validated['nama'],
            'email' => mb_strtolower(trim($validated['email'])),
        ];
        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);
        MahasiswaDetail::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nim' => $validated['nim'],
                'universitas' => $validated['universitas'],
            ]
        );

        return back()->with('success', "Detail mahasiswa {$user->nama} berhasil diperbarui.");
    }

    public function riwayatKelasMahasiswa(Request $request)
    {
        $query = User::where('role', 'mahasiswa')
            ->with([
                'mahasiswaDetail',
                'enrollments' => fn($q) => $q->with('kelas.pengajar')->latest(),
            ])
            ->withCount(['enrollments as paid_classes_count' => fn($q) => $q->where('payment_status', 'paid')]);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhereHas('mahasiswaDetail', fn($q2) => $q2->where('nim', 'like', "%{$s}%")->orWhere('universitas', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('kelas_id')) {
            $kelasId = $request->kelas_id;
            $query->whereHas('enrollments', fn($q) => $q->where('kelas_id', $kelasId));
        }

        if ($request->filled('mahasiswa_id')) {
            $query->where('id', $request->mahasiswa_id);
        }

        $mahasiswaList = $query->orderBy('nama')->paginate(15);
        $kelasList = Kelas::with('pengajar')->orderBy('nama_kelas')->get();

        return view('admin.mahasiswa-riwayat-kelas', compact('mahasiswaList', 'kelasList'));
    }

    public function pindahKelas(Request $request)
    {
        $statusFilter = $request->query('status');
        $query = PindahKelasRequest::with(['mahasiswa.mahasiswaDetail', 'kelasAsal.pengajar', 'kelasTujuan.pengajar', 'processor'])
            ->latest();

        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $statusFilter);
        }

        $requestsList = $query->paginate(15);
        $pendingCount = PindahKelasRequest::where('status', 'pending')->count();
        $approvedCount = PindahKelasRequest::where('status', 'approved')->count();
        $rejectedCount = PindahKelasRequest::where('status', 'rejected')->count();

        $mahasiswaWithPaidClasses = User::where('role', 'mahasiswa')
            ->whereHas('enrollments', fn($q) => $q->where('payment_status', 'paid'))
            ->with(['enrollments' => fn($q) => $q->where('payment_status', 'paid')->with('kelas')])
            ->orderBy('nama')
            ->get();

        $kelasList = Kelas::with('pengajar')->orderBy('nama_kelas')->get();

        return view('admin.mahasiswa-pindah-kelas', compact(
            'requestsList',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'mahasiswaWithPaidClasses',
            'kelasList',
            'statusFilter'
        ));
    }

    public function storePindahKelas(Request $request)
    {
        $validated = $request->validate([
            'mahasiswa_id' => 'required|exists:users,id',
            'kelas_asal_id' => 'required|exists:kelas,id|different:kelas_tujuan_id',
            'kelas_tujuan_id' => 'required|exists:kelas,id',
            'alasan' => 'required|string|max:1000',
            'langsung_setujui' => 'nullable|boolean',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        $mahasiswa = User::findOrFail($validated['mahasiswa_id']);
        if ($mahasiswa->role !== 'mahasiswa') {
            return back()->with('error', 'User yang dipilih bukan mahasiswa.');
        }

        try {
            DB::transaction(function () use ($validated, $request) {
                $status = 'pending';
                $processedBy = null;
                $processedAt = null;

                if ($request->boolean('langsung_setujui', true)) {
                    $this->executeClassTransfer(
                        (int) $validated['mahasiswa_id'],
                        (int) $validated['kelas_asal_id'],
                        (int) $validated['kelas_tujuan_id']
                    );
                    $status = 'approved';
                    $processedBy = auth()->id();
                    $processedAt = now();
                }

                PindahKelasRequest::create([
                    'mahasiswa_id' => $validated['mahasiswa_id'],
                    'kelas_asal_id' => $validated['kelas_asal_id'],
                    'kelas_tujuan_id' => $validated['kelas_tujuan_id'],
                    'alasan' => $validated['alasan'],
                    'status' => $status,
                    'catatan_admin' => $validated['catatan_admin'] ?? null,
                    'processed_by' => $processedBy,
                    'processed_at' => $processedAt,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $request->boolean('langsung_setujui', true)
            ? "Pemindahan kelas untuk {$mahasiswa->nama} berhasil diproses."
            : "Pengajuan pindah kelas untuk {$mahasiswa->nama} berhasil dicatat.");
    }

    public function approvePindahKelas(Request $request, PindahKelasRequest $pindahKelas)
    {
        if (!$pindahKelas->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($pindahKelas, $validated) {
                $this->executeClassTransfer(
                    $pindahKelas->mahasiswa_id,
                    $pindahKelas->kelas_asal_id,
                    $pindahKelas->kelas_tujuan_id
                );

                $pindahKelas->update([
                    'status' => 'approved',
                    'catatan_admin' => $validated['catatan_admin'] ?? $pindahKelas->catatan_admin,
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan pindah kelas disetujui dan mahasiswa telah dipindahkan.');
    }

    public function rejectPindahKelas(Request $request, PindahKelasRequest $pindahKelas)
    {
        if (!$pindahKelas->isPending()) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        $pindahKelas->update([
            'status' => 'rejected',
            'catatan_admin' => $validated['catatan_admin'] ?? 'Ditolak oleh admin.',
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan pindah kelas telah ditolak.');
    }

    public function updatePengajar(Request $request, User $user)
    {
        if ($user->role !== 'pengajar') {
            abort(404);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'spesialisasi' => 'nullable|string|max:255',
            'kontak' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:1000',
            'password' => 'nullable|string|min:8',
        ]);

        $updateData = [
            'nama' => $validated['nama'],
            'email' => mb_strtolower(trim($validated['email'])),
        ];
        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);
        PengajarDetail::updateOrCreate(
            ['user_id' => $user->id],
            [
                'spesialisasi' => $validated['spesialisasi'] ?? null,
                'kontak' => $validated['kontak'] ?? null,
                'bio' => $validated['bio'] ?? null,
            ]
        );

        return back()->with('success', "Akun pengajar {$user->nama} berhasil diperbarui.");
    }

    public function kelasPengajar(Request $request)
    {
        $query = Kelas::with('pengajar.pengajarDetail')
            ->withCount(['activeEnrollments', 'pertemuan', 'kuis']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama_kelas', 'like', "%{$s}%")
                  ->orWhere('deskripsi', 'like', "%{$s}%")
                  ->orWhereHas('pengajar', fn($q2) => $q2->where('nama', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('pengajar_id')) {
            $query->where('pengajar_id', $request->pengajar_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $kelasList = $query->latest()->paginate(15);
        $pengajarList = User::where('role', 'pengajar')->orderBy('nama')->get();

        return view('admin.pengajar-kelas', compact('kelasList', 'pengajarList'));
    }

    public function updateKelasPengajar(Request $request, Kelas $kela)
    {
        $validated = $request->validate([
            'pengajar_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if (!User::where('id', $value)->where('role', 'pengajar')->exists()) {
                        $fail('Pengajar yang dipilih tidak valid.');
                    }
                },
            ],
            'nama_kelas' => 'required|string|max:150',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        $kela->update([
            'pengajar_id' => $validated['pengajar_id'],
            'nama_kelas' => $validated['nama_kelas'],
            'harga' => $validated['harga'],
            'deskripsi' => $validated['deskripsi'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kelas \"{$kela->nama_kelas}\" berhasil diperbarui oleh admin.");
    }

    private function executeClassTransfer(int $mahasiswaId, int $kelasAsalId, int $kelasTujuanId): void
    {
        if ($kelasAsalId === $kelasTujuanId) {
            throw new \RuntimeException('Kelas asal dan kelas tujuan tidak boleh sama.');
        }

        $sourceEnrollment = Enrollment::where('mahasiswa_id', $mahasiswaId)
            ->where('kelas_id', $kelasAsalId)
            ->where('payment_status', 'paid')
            ->first();

        if (!$sourceEnrollment) {
            throw new \RuntimeException('Mahasiswa tidak memiliki kepesertaan aktif pada kelas asal.');
        }

        $targetEnrollment = Enrollment::where('mahasiswa_id', $mahasiswaId)
            ->where('kelas_id', $kelasTujuanId)
            ->first();

        if ($targetEnrollment && $targetEnrollment->payment_status === 'paid') {
            throw new \RuntimeException('Mahasiswa sudah terdaftar aktif pada kelas tujuan.');
        }

        $paymentId = $sourceEnrollment->payment_id ?: ('PINDAH-' . strtoupper(uniqid()));

        if ($targetEnrollment) {
            $targetEnrollment->update([
                'payment_status' => 'paid',
                'payment_id' => $paymentId,
                'paid_at' => $sourceEnrollment->paid_at ?? now(),
            ]);
        } else {
            Enrollment::create([
                'mahasiswa_id' => $mahasiswaId,
                'kelas_id' => $kelasTujuanId,
                'payment_status' => 'paid',
                'payment_id' => $paymentId,
                'paid_at' => $sourceEnrollment->paid_at ?? now(),
            ]);
        }

        $sourceEnrollment->delete();
    }

    public function destroyUser(User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Tidak bisa menghapus akun admin.');
        }

        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    /* ─── Change Password ─── */

    public function changePassword(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Tidak bisa mengubah password admin.');
        }

        $request->validate([
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => $request->new_password,
        ]);

        return back()->with('success', "Password {$user->nama} berhasil diubah.");
    }

    /* ─── Export PDF ─── */

    public function exportMahasiswaPdf()
    {
        $mahasiswaList = User::where('role', 'mahasiswa')
            ->with(['mahasiswaDetail', 'enrollments' => fn($q) => $q->where('payment_status', 'paid')])
            ->orderBy('nama')
            ->get();

        $pdf = Pdf::loadView('admin.mahasiswa-pdf', compact('mahasiswaList'));
        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('Data_Mahasiswa_SobatMedis_' . now()->format('Ymd') . '.pdf');
    }

    public function exportPengajarPdf()
    {
        $pengajarList = User::where('role', 'pengajar')
            ->with('pengajarDetail')
            ->withCount('kelasAsTeacher')
            ->orderBy('nama')
            ->get();

        $pdf = Pdf::loadView('admin.pengajar-pdf', compact('pengajarList'));
        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('Data_Pengajar_SobatMedis_' . now()->format('Ymd') . '.pdf');
    }

    /* ─── Berikan Kelas Gratis ─── */

    public function grantFreeClass(Request $request)
    {
        $request->validate([
            'mahasiswa_id' => 'required|exists:users,id',
            'kelas_id' => 'required|exists:kelas,id',
        ]);

        $user = User::findOrFail($request->mahasiswa_id);
        if ($user->role !== 'mahasiswa') {
            return back()->with('error', 'User bukan mahasiswa.');
        }

        $existing = Enrollment::where('mahasiswa_id', $request->mahasiswa_id)
            ->where('kelas_id', $request->kelas_id)
            ->first();

        if ($existing) {
            if ($existing->payment_status === 'paid') {
                return back()->with('error', 'Mahasiswa sudah terdaftar di kelas ini.');
            }
            $existing->update([
                'payment_status' => 'paid',
                'payment_id' => 'FREE-ADMIN-' . strtoupper(uniqid()),
            ]);
        } else {
            Enrollment::create([
                'mahasiswa_id' => $request->mahasiswa_id,
                'kelas_id' => $request->kelas_id,
                'payment_status' => 'paid',
                'payment_id' => 'FREE-ADMIN-' . strtoupper(uniqid()),
            ]);
        }

        $kelas = Kelas::findOrFail($request->kelas_id);
        return back()->with('success', "Kelas \"{$kelas->nama_kelas}\" berhasil diberikan gratis ke {$user->nama}.");
    }

    /* ─── Riwayat Transaksi ─── */

    public function transaksi(Request $request)
    {
        $query = Enrollment::with(['mahasiswa', 'kelas.pengajar']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('payment_id', 'like', "%{$s}%")
                  ->orWhereHas('mahasiswa', fn($q2) => $q2->where('nama', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))
                  ->orWhereHas('kelas', fn($q2) => $q2->where('nama_kelas', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }

        $transactions = $query->latest()->paginate(20);

        $totalTransactions = Enrollment::count();
        $paidCount = Enrollment::where('payment_status', 'paid')->count();
        $pendingCount = Enrollment::where('payment_status', 'pending')->count();
        $totalRevenue = Enrollment::where('payment_status', 'paid')
            ->whereHas('kelas')
            ->with('kelas')
            ->get()
            ->sum(fn($e) => $e->kelas->harga ?? 0);

        return view('admin.transaksi', compact('transactions', 'totalTransactions', 'paidCount', 'pendingCount', 'totalRevenue'));
    }

    /* ─── Approve / Reject Pembayaran ─── */

    public function approvePayment(Enrollment $enrollment)
    {
        $enrollment->load(['kelas', 'mahasiswa']);
        $enrollment->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        return back()->with('success', "Pembayaran untuk \"{$enrollment->kelas->nama_kelas}\" oleh {$enrollment->mahasiswa->nama} berhasil disetujui.");
    }

    public function rejectPayment(Enrollment $enrollment)
    {
        $enrollment->load(['kelas', 'mahasiswa']);
        $enrollment->update([
            'payment_status' => 'failed',
        ]);

        return back()->with('success', "Pembayaran untuk \"{$enrollment->kelas->nama_kelas}\" oleh {$enrollment->mahasiswa->nama} ditolak.");
    }

    /* ─── Pengajar Unggulan (Landing Page) ─── */

    public function infoPengajar()
    {
        $unggulan = PengajarUnggulan::where('tipe', 'unggulan')->orderBy('urutan')->orderBy('id')->get();
        $rekan    = PengajarUnggulan::where('tipe', 'rekan')->orderBy('urutan')->orderBy('id')->get();
        return view('admin.info-pengajar', compact('unggulan', 'rekan'));
    }

    public function storePengajarUnggulan(Request $request)
    {
        $data = $request->validate([
            'nama'         => 'required|string|max:255',
            'spesialisasi' => 'nullable|string|max:255',
            'foto_file'    => 'nullable|image|max:4096',
            'deskripsi'    => 'nullable|string|max:1000',
            'keahlian'     => 'nullable|string|max:500',
            'motivasi'     => 'nullable|string|max:300',
            'urutan'       => 'nullable|integer|min:0',
            'aktif'        => 'nullable|boolean',
            'tipe'         => 'required|in:unggulan,rekan',
        ]);

        $foto = null;
        if ($request->hasFile('foto_file')) {
            $file     = $request->file('foto_file');
            $filename = 'pu_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $destPath = public_path('uploads/pengajar-unggulan');
            if (!File::isDirectory($destPath)) {
                File::makeDirectory($destPath, 0755, true);
            }
            $file->move($destPath, $filename);
            $foto = 'uploads/pengajar-unggulan/' . $filename;
        }

        PengajarUnggulan::create([
            'nama'         => $data['nama'],
            'spesialisasi' => $data['spesialisasi'] ?? null,
            'foto'         => $foto,
            'deskripsi'    => $data['deskripsi'] ?? null,
            'keahlian'     => $data['keahlian'] ?? null,
            'motivasi'     => $data['motivasi'] ?? null,
            'urutan'       => $data['urutan'] ?? 0,
            'aktif'        => $request->boolean('aktif', true),
            'tipe'         => $data['tipe'],
        ]);

        return back()->with('success', ($data['tipe'] === 'unggulan' ? 'Pengajar Unggulan' : 'Rekan Pengajar') . ' berhasil ditambahkan.');
    }

    public function updatePengajarUnggulan(Request $request, PengajarUnggulan $pengajarUnggulan)
    {
        $data = $request->validate([
            'nama'         => 'required|string|max:255',
            'spesialisasi' => 'nullable|string|max:255',
            'foto_file'    => 'nullable|image|max:4096',
            'deskripsi'    => 'nullable|string|max:1000',
            'keahlian'     => 'nullable|string|max:500',
            'motivasi'     => 'nullable|string|max:300',
            'urutan'       => 'nullable|integer|min:0',
            'aktif'        => 'nullable|boolean',
            'tipe'         => 'nullable|in:unggulan,rekan',
        ]);

        $foto = $pengajarUnggulan->foto;
        if ($request->hasFile('foto_file')) {
            if ($foto && !filter_var($foto, FILTER_VALIDATE_URL) && File::exists(public_path($foto))) {
                File::delete(public_path($foto));
            }
            $file     = $request->file('foto_file');
            $filename = 'pu_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $destPath = public_path('uploads/pengajar-unggulan');
            if (!File::isDirectory($destPath)) {
                File::makeDirectory($destPath, 0755, true);
            }
            $file->move($destPath, $filename);
            $foto = 'uploads/pengajar-unggulan/' . $filename;
        }

        $pengajarUnggulan->update([
            'nama'         => $data['nama'],
            'spesialisasi' => $data['spesialisasi'] ?? null,
            'foto'         => $foto,
            'deskripsi'    => $data['deskripsi'] ?? null,
            'keahlian'     => $data['keahlian'] ?? null,
            'motivasi'     => $data['motivasi'] ?? null,
            'urutan'       => $data['urutan'] ?? 0,
            'aktif'        => $request->boolean('aktif', true),
            'tipe'         => $data['tipe'] ?? $pengajarUnggulan->tipe,
        ]);

        return back()->with('success', 'Data berhasil diperbarui.');
    }

    public function destroyPengajarUnggulan(PengajarUnggulan $pengajarUnggulan)
    {
        $pengajarUnggulan->delete();
        return back()->with('success', 'Pengajar Unggulan berhasil dihapus.');
    }

    /* ─── Prestasi ─── */

    public function prestasi()
    {
        $list = Prestasi::orderBy('tipe')->orderBy('urutan')->orderBy('id')->get();
        return view('admin.prestasi', compact('list'));
    }

    public function storePrestasi(Request $request)
    {
        $data = $request->validate([
            'judul'       => 'required|string|max:255',
            'deskripsi'   => 'nullable|string|max:1000',
            'foto_file'   => 'nullable|image|max:4096',
            'tipe'        => 'required|in:featured,mahasiswa,pengajar',
            'urutan'      => 'nullable|integer|min:0',
            'aktif'       => 'nullable|boolean',
        ]);

        $foto = null;
        if ($request->hasFile('foto_file')) {
            $file     = $request->file('foto_file');
            $filename = 'prestasi_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $destPath = public_path('uploads/prestasi');
            if (!File::isDirectory($destPath)) File::makeDirectory($destPath, 0755, true);
            $file->move($destPath, $filename);
            $foto = 'uploads/prestasi/' . $filename;
        }

        Prestasi::create([
            'judul'     => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'foto'      => $foto,
            'tipe'      => $data['tipe'],
            'urutan'    => $data['urutan'] ?? 0,
            'aktif'     => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Prestasi berhasil ditambahkan.');
    }

    public function updatePrestasi(Request $request, Prestasi $prestasi)
    {
        $data = $request->validate([
            'judul'       => 'required|string|max:255',
            'deskripsi'   => 'nullable|string|max:1000',
            'foto_file'   => 'nullable|image|max:4096',
            'tipe'        => 'required|in:featured,mahasiswa,pengajar',
            'urutan'      => 'nullable|integer|min:0',
            'aktif'       => 'nullable|boolean',
        ]);

        $foto = $prestasi->foto;
        if ($request->hasFile('foto_file')) {
            if ($foto && !filter_var($foto, FILTER_VALIDATE_URL) && File::exists(public_path($foto))) {
                File::delete(public_path($foto));
            }
            $file     = $request->file('foto_file');
            $filename = 'prestasi_' . time() . '_' . uniqid() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $destPath = public_path('uploads/prestasi');
            if (!File::isDirectory($destPath)) File::makeDirectory($destPath, 0755, true);
            $file->move($destPath, $filename);
            $foto = 'uploads/prestasi/' . $filename;
        }

        $prestasi->update([
            'judul'     => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'foto'      => $foto,
            'tipe'      => $data['tipe'],
            'urutan'    => $data['urutan'] ?? 0,
            'aktif'     => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Prestasi berhasil diperbarui.');
    }

    public function destroyPrestasi(Prestasi $prestasi)
    {
        if ($prestasi->foto && !filter_var($prestasi->foto, FILTER_VALIDATE_URL) && File::exists(public_path($prestasi->foto))) {
            File::delete(public_path($prestasi->foto));
        }
        $prestasi->delete();
        return back()->with('success', 'Prestasi berhasil dihapus.');
    }
}
