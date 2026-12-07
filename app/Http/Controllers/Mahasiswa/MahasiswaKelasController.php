<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\MateriFile;
use App\Models\Pertemuan;
use App\Models\PindahKelasRequest;
use App\Models\TugasSubmission;
use App\Services\DocumentWatermarkService;
use App\Services\ModuleContentExtractorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MahasiswaKelasController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $enrolledKelas = $user->enrolledKelas()
            ->wherePivot('payment_status', 'paid')
            ->with('pengajar')
            ->withCount('pertemuan')
            ->get();

        foreach ($enrolledKelas as $kelas) {
            $totalTugas = $kelas->pertemuan()->where('tipe', 'tugas')->count();
            $submittedTugas = TugasSubmission::whereHas('pertemuan', fn($q) => $q->where('kelas_id', $kelas->id))
                ->where('mahasiswa_id', $user->id)->count();
            $kelas->progress = $totalTugas > 0 ? round(($submittedTugas / $totalTugas) * 100) : 0;
            $kelas->submitted = $submittedTugas;
            $kelas->total_tugas = $totalTugas;
        }

        $enrolledIds = $enrolledKelas->pluck('id')->all();
        $targetKelasList = Kelas::where('is_active', true)
            ->whereNotIn('id', $enrolledIds)
            ->with('pengajar')
            ->orderBy('nama_kelas')
            ->get();

        $pindahRequests = PindahKelasRequest::where('mahasiswa_id', $user->id)
            ->with(['kelasAsal', 'kelasTujuan'])
            ->latest()
            ->get();

        return view('mahasiswa.kelas.index', compact('enrolledKelas', 'targetKelasList', 'pindahRequests'));
    }

    public function requestPindahKelas(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'kelas_asal_id' => 'required|exists:kelas,id|different:kelas_tujuan_id',
            'kelas_tujuan_id' => 'required|exists:kelas,id',
            'alasan' => 'required|string|max:1000',
        ]);

        $isEnrolledSource = $user->enrollments()
            ->where('kelas_id', $validated['kelas_asal_id'])
            ->where('payment_status', 'paid')
            ->exists();

        if (!$isEnrolledSource) {
            return back()->with('error', 'Anda tidak terdaftar aktif pada kelas asal yang dipilih.');
        }

        $isEnrolledTarget = $user->enrollments()
            ->where('kelas_id', $validated['kelas_tujuan_id'])
            ->where('payment_status', 'paid')
            ->exists();

        if ($isEnrolledTarget) {
            return back()->with('error', 'Anda sudah terdaftar di kelas tujuan tersebut.');
        }

        $hasPending = PindahKelasRequest::where('mahasiswa_id', $user->id)
            ->where('kelas_asal_id', $validated['kelas_asal_id'])
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'Masih ada pengajuan pindah kelas yang sedang menunggu persetujuan admin untuk kelas tersebut.');
        }

        PindahKelasRequest::create([
            'mahasiswa_id' => $user->id,
            'kelas_asal_id' => $validated['kelas_asal_id'],
            'kelas_tujuan_id' => $validated['kelas_tujuan_id'],
            'alasan' => $validated['alasan'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan pindah kelas berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function show(Kelas $kela)
    {
        $user = auth()->user();

        $enrolled = $user->enrollments()->where('kelas_id', $kela->id)->where('payment_status', 'paid')->exists();
        if (!$enrolled) abort(403, 'Anda belum terdaftar di kelas ini.');

        $kela->load([
            'pengajar',
            'pertemuan.materiFiles',
            'pertemuan.absensi',
            'pertemuan.kuis' => fn($q) => $q->where('is_active', true)->with(['soal', 'hasil']),
        ]);

        $submissions = TugasSubmission::where('mahasiswa_id', $user->id)
            ->whereHas('pertemuan', fn($q) => $q->where('kelas_id', $kela->id))
            ->get()
            ->keyBy('pertemuan_id');

        // Absensi map for current user
        $absensiMap = Absensi::where('mahasiswa_id', $user->id)
            ->whereHas('pertemuan', fn($q) => $q->where('kelas_id', $kela->id))
            ->get()
            ->keyBy('pertemuan_id');

        // Legacy fallback: active quizzes not attached to any module
        $unassignedKuis = $kela->kuis()
            ->where('is_active', true)
            ->whereNull('pertemuan_id')
            ->with(['soal', 'hasil'])
            ->get();

        return view('mahasiswa.kelas.show', ['kelas' => $kela, 'submissions' => $submissions, 'absensiMap' => $absensiMap, 'unassignedKuis' => $unassignedKuis]);
    }

    /* ─── Detail Pertemuan/Tugas ─── */

    public function showPertemuan(Pertemuan $pertemuan)
    {
        $user = auth()->user();
        $kelas = $pertemuan->kelas;

        $enrolled = $user->enrollments()->where('kelas_id', $kelas->id)->where('payment_status', 'paid')->exists();
        if (!$enrolled) abort(403, 'Anda belum terdaftar di kelas ini.');

        $pertemuan->load([
            'materiFiles',
            'kelas.pengajar',
            'kuis' => fn($q) => $q->where('is_active', true)->with(['soal', 'hasil']),
        ]);

        // Get absensi for this user
        $absensi = Absensi::where('pertemuan_id', $pertemuan->id)->where('mahasiswa_id', $user->id)->first();

        // Get submission if tugas
        $submission = null;
        if ($pertemuan->isTugas()) {
            $submission = TugasSubmission::where('pertemuan_id', $pertemuan->id)->where('mahasiswa_id', $user->id)->first();
        }

        return view('mahasiswa.kelas.pertemuan', compact('pertemuan', 'kelas', 'absensi', 'submission'));
    }

    /* ─── Inline Module File Preview (Tanpa Download) ─── */

    public function previewMateri(MateriFile $materiFile)
    {
        $user = auth()->user();
        $materiFile->loadMissing('pertemuan.kelas');
        $pertemuan = $materiFile->pertemuan;
        $kelas = $pertemuan->kelas;

        $enrolled = $user->enrollments()
            ->where('kelas_id', $kelas->id)
            ->where('payment_status', 'paid')
            ->exists();

        if (!$enrolled) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        $absPath = public_path($materiFile->file_path);
        if (!file_exists($absPath)) {
            abort(404, 'File materi tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($materiFile->file_name, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            $inlineName = pathinfo($materiFile->file_name, PATHINFO_FILENAME) . '_SobatMedis.pdf';
            try {
                $service = new DocumentWatermarkService();
                $pdfPath = $service->processForDownload($materiFile->file_path, $materiFile->file_name);
            } catch (\Throwable $e) {
                Log::warning('Inline PDF watermark fallback: ' . $e->getMessage());
                $pdfPath = $absPath;
            }

            return response()->file($pdfPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $inlineName . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $extractor = new ModuleContentExtractorService();
        $extracted = $extractor->extract($absPath, $materiFile->file_name);

        return response()
            ->view('mahasiswa.kelas.materi-preview', compact('materiFile', 'pertemuan', 'kelas', 'extracted', 'user', 'ext'))
            ->header('Cache-Control', 'no-store, no-cache')
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    /* ─── Secure PDF Download (Watermarked) ─── */

    public function downloadMateri(MateriFile $materiFile)
    {
        $user     = auth()->user();
        $pertemuan = $materiFile->pertemuan;
        $kelas    = $pertemuan->kelas;

        // Pastikan mahasiswa sudah enrolled dan payment paid
        $enrolled = $user->enrollments()
            ->where('kelas_id', $kelas->id)
            ->where('payment_status', 'paid')
            ->exists();

        if (!$enrolled) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        try {
            $service   = new DocumentWatermarkService();
            $pdfPath   = $service->processForDownload($materiFile->file_path, $materiFile->file_name);

            $downloadName = pathinfo($materiFile->file_name, PATHINFO_FILENAME) . '_SobatMedis.pdf';

            return response()->file($pdfPath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
                'Cache-Control'       => 'no-store, no-cache',
            ]);
        } catch (\Throwable $e) {
            Log::error('DocumentWatermarkService error: ' . $e->getMessage());
            // Fallback: direct download of original file
            $absPath = public_path($materiFile->file_path);
            if (!file_exists($absPath)) abort(404);
            return response()->download($absPath, $materiFile->file_name);
        }
    }

    /* ─── Submit Tugas + Auto-Absensi ─── */

    public function submitTugas(Request $request, Pertemuan $pertemuan)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
            'catatan' => 'nullable|string',
        ]);

        $user = auth()->user();

        $enrolled = $user->enrollments()->where('kelas_id', $pertemuan->kelas_id)->where('payment_status', 'paid')->exists();
        if (!$enrolled) abort(403);

        $file = $request->file('file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('uploads/submissions'), $filename);
        $path = 'uploads/submissions/' . $filename;

        TugasSubmission::updateOrCreate(
            ['pertemuan_id' => $pertemuan->id, 'mahasiswa_id' => $user->id],
            ['file_path' => $path, 'catatan' => $request->catatan]
        );

        // Auto-absensi: mark as "hadir" when submitting tugas
        Absensi::updateOrCreate(
            ['pertemuan_id' => $pertemuan->id, 'mahasiswa_id' => $user->id],
            ['status' => 'hadir', 'keterangan' => 'Otomatis hadir — tugas dikumpulkan']
        );

        return back()->with('success', 'Tugas berhasil dikumpulkan. Absensi otomatis tercatat.');
    }
}
