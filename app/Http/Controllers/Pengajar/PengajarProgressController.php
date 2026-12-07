<?php

namespace App\Http\Controllers\Pengajar;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;

class PengajarProgressController extends Controller
{
    /**
     * Display overall and per-class student competency progress across all classes owned by this teacher.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $kelasList = $this->loadTeacherClassesQuery($user->id)->get();

        $allRows = collect();
        $kelasSummaries = collect();

        foreach ($kelasList as $kelas) {
            $classRows = $kelas->activeEnrollments
                ->filter(fn($enrollment) => $enrollment->mahasiswa !== null)
                ->map(fn($enrollment) => $this->buildStudentClassProgress($kelas, $enrollment->mahasiswa))
                ->values();

            $allRows = $allRows->concat($classRows);

            $scoredRows = $classRows->filter(fn($r) => $r['skor_kemampuan'] !== null);
            $kelasSummaries->push([
                'kelas' => $kelas,
                'jumlah_mahasiswa' => $classRows->count(),
                'total_pertemuan' => $kelas->pertemuan->where('tipe', 'pertemuan')->count(),
                'total_tugas' => $kelas->pertemuan->where('tipe', 'tugas')->count(),
                'total_kuis' => $kelas->kuis->where('is_active', true)->count(),
                'avg_progres' => $classRows->count() > 0 ? (int) round($classRows->avg('progres_persen')) : 0,
                'avg_kemampuan' => $scoredRows->count() > 0 ? round($scoredRows->avg('skor_kemampuan'), 1) : null,
                'perlu_perhatian' => $classRows->where('status_key', 'perlu_perhatian')->count(),
                'tuntas' => $classRows->where('status_key', 'tuntas')->count(),
            ]);
        }

        // Apply optional UI filters
        $selectedKelasId = $request->query('kelas_id');
        $search = trim((string) $request->query('search', ''));
        $selectedStatus = $request->query('status');

        $filteredRows = $allRows->filter(function ($row) use ($selectedKelasId, $search, $selectedStatus) {
            if ($selectedKelasId && (string) $row['kelas']->id !== (string) $selectedKelasId) {
                return false;
            }
            if ($selectedStatus && $row['status_key'] !== $selectedStatus) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $nama = mb_strtolower($row['mahasiswa']->nama ?? '');
                $email = mb_strtolower($row['mahasiswa']->email ?? '');
                $kelasNama = mb_strtolower($row['kelas']->nama_kelas ?? '');
                if (!str_contains($nama, $needle) && !str_contains($email, $needle) && !str_contains($kelasNama, $needle)) {
                    return false;
                }
            }
            return true;
        });

        // Sort so students needing guidance appear first, then higher progress & alphabetically
        $statusPriority = [
            'perlu_perhatian' => 1,
            'berjalan' => 2,
            'tuntas' => 3,
            'belum_mulai' => 4,
        ];

        $progressRows = $filteredRows->sortBy([
            fn($a, $b) => ($statusPriority[$a['status_key']] ?? 9) <=> ($statusPriority[$b['status_key']] ?? 9),
            fn($a, $b) => strcmp($a['mahasiswa']->nama ?? '', $b['mahasiswa']->nama ?? ''),
        ])->values();

        // Global summary metrics across all owned classes
        $scoredAll = $allRows->filter(fn($r) => $r['skor_kemampuan'] !== null);
        $summary = [
            'total_kelas' => $kelasList->count(),
            'total_mahasiswa' => $allRows->pluck('mahasiswa.id')->unique()->count(),
            'total_enrollments' => $allRows->count(),
            'avg_progres' => $allRows->count() > 0 ? (int) round($allRows->avg('progres_persen')) : 0,
            'avg_kemampuan' => $scoredAll->count() > 0 ? round($scoredAll->avg('skor_kemampuan'), 1) : null,
            'perlu_perhatian' => $allRows->where('status_key', 'perlu_perhatian')->count(),
            'tuntas' => $allRows->where('status_key', 'tuntas')->count(),
        ];

        return view('pengajar.progress.index', compact(
            'kelasList',
            'kelasSummaries',
            'progressRows',
            'summary',
            'selectedKelasId',
            'search',
            'selectedStatus'
        ));
    }

    /**
     * Display detailed competency breakdown (quizzes, KKM, tasks, attendance) for one student in one class.
     */
    public function show(Kelas $kela, User $mahasiswa)
    {
        if ($kela->pengajar_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $isEnrolled = $kela->activeEnrollments()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->exists();

        if (!$isEnrolled) {
            abort(404, 'Mahasiswa tidak terdaftar aktif pada kelas ini.');
        }

        $kela->load($this->classRelations());
        $mahasiswa->loadMissing('mahasiswaDetail');

        $progress = $this->buildStudentClassProgress($kela, $mahasiswa);

        return view('pengajar.progress.show', [
            'kelas' => $kela,
            'mahasiswa' => $mahasiswa,
            'progress' => $progress,
        ]);
    }

    private function loadTeacherClassesQuery(int $pengajarId)
    {
        return Kelas::where('pengajar_id', $pengajarId)
            ->with($this->classRelations())
            ->orderBy('nama_kelas');
    }

    private function classRelations(): array
    {
        return [
            'activeEnrollments.mahasiswa.mahasiswaDetail',
            'pertemuan' => fn($q) => $q->orderBy('tanggal'),
            'pertemuan.absensi',
            'pertemuan.tugasSubmissions',
            'kuis' => fn($q) => $q->where('is_active', true)->orderBy('created_at'),
            'kuis.pertemuan',
            'kuis.hasil',
        ];
    }

    /**
     * Compute student progress & competency metrics from eager-loaded class data.
     */
    private function buildStudentClassProgress(Kelas $kelas, User $mahasiswa): array
    {
        $pertemuanMateri = $kelas->pertemuan->where('tipe', 'pertemuan')->values();
        $pertemuanTugas = $kelas->pertemuan->where('tipe', 'tugas')->values();
        $activeKuis = $kelas->kuis->where('is_active', true)->values();

        // Attendance details
        $absensiDetails = $pertemuanMateri->map(function ($p) use ($mahasiswa) {
            $record = $p->absensi->firstWhere('mahasiswa_id', $mahasiswa->id);
            return [
                'pertemuan' => $p,
                'status' => $record?->status ?? 'belum_diabsen',
                'keterangan' => $record?->keterangan,
            ];
        });

        $totalPertemuan = $pertemuanMateri->count();
        $hadirCount = $absensiDetails->where('status', 'hadir')->count();
        $izinCount = $absensiDetails->where('status', 'izin')->count();
        $tidakHadirCount = $absensiDetails->where('status', 'tidak_hadir')->count();
        $absensiPersen = $totalPertemuan > 0 ? round(($hadirCount / $totalPertemuan) * 100, 1) : null;

        // Task submission & grading details
        $tugasDetails = $pertemuanTugas->map(function ($p) use ($mahasiswa) {
            $submission = $p->tugasSubmissions->firstWhere('mahasiswa_id', $mahasiswa->id);
            return [
                'pertemuan' => $p,
                'submission' => $submission,
                'submitted' => $submission !== null,
                'nilai' => ($submission && $submission->nilai !== null) ? (float) $submission->nilai : null,
            ];
        });

        $totalTugas = $pertemuanTugas->count();
        $tugasSelesaiCount = $tugasDetails->where('submitted', true)->count();
        $gradedTugas = $tugasDetails->filter(fn($t) => $t['nilai'] !== null);
        $avgTugas = $gradedTugas->count() > 0 ? round($gradedTugas->avg('nilai'), 1) : null;

        // Quiz completion, KKM compliance, and scores
        $kuisDetails = $activeKuis->map(function ($kuis) use ($mahasiswa) {
            $hasil = $kuis->hasil->firstWhere('mahasiswa_id', $mahasiswa->id);
            $completed = $hasil && $hasil->isCompleted();
            $kkm = $kuis->effectiveKkm();
            $nilai = ($completed && $hasil->nilai !== null) ? (float) $hasil->nilai : null;
            $lulusKkm = ($completed && $nilai !== null) ? ($nilai >= $kkm) : null;

            return [
                'kuis' => $kuis,
                'hasil' => $hasil,
                'completed' => $completed,
                'kkm' => $kkm,
                'nilai' => $nilai,
                'lulus_kkm' => $lulusKkm,
            ];
        });

        $totalKuis = $activeKuis->count();
        $completedKuis = $kuisDetails->where('completed', true);
        $kuisSelesaiCount = $completedKuis->count();
        $kuisLulusCount = $kuisDetails->where('lulus_kkm', true)->count();
        $kuisGagalCount = $kuisDetails->where('lulus_kkm', false)->count();
        $scoredKuis = $completedKuis->filter(fn($k) => $k['nilai'] !== null);
        $avgKuis = $scoredKuis->count() > 0 ? round($scoredKuis->avg('nilai'), 1) : null;

        // Combined competency average across all graded quizzes and graded assignments
        $allEvaluatedScores = $scoredKuis->pluck('nilai')->concat($gradedTugas->pluck('nilai'));
        $skorKemampuan = $allEvaluatedScores->count() > 0 ? round($allEvaluatedScores->avg(), 1) : null;

        // Overall activity completion percentage
        $totalKomponen = $totalKuis + $totalTugas + $totalPertemuan;
        $selesaiKomponen = $kuisSelesaiCount + $tugasSelesaiCount + $hadirCount;
        $progresPersen = $totalKomponen > 0 ? (int) round(($selesaiKomponen / $totalKomponen) * 100) : 0;

        // Competency status classification
        if ($kuisGagalCount > 0) {
            $statusKey = 'perlu_perhatian';
            $statusLabel = 'Perlu Bimbingan (< KKM)';
            $badgeClass = 'badge-danger';
        } elseif ($totalKomponen === 0 || ($kuisSelesaiCount === 0 && $tugasSelesaiCount === 0 && $hadirCount === 0)) {
            $statusKey = 'belum_mulai';
            $statusLabel = 'Belum Mulai';
            $badgeClass = 'badge-neutral';
        } elseif (($totalKuis === 0 || ($kuisSelesaiCount === $totalKuis && $kuisGagalCount === 0)) && ($totalTugas === 0 || $tugasSelesaiCount === $totalTugas)) {
            $statusKey = 'tuntas';
            $statusLabel = 'Tuntas / Kompeten';
            $badgeClass = 'badge-success';
        } else {
            $statusKey = 'berjalan';
            $statusLabel = 'Dalam Progres';
            $badgeClass = 'badge-primary';
        }

        return [
            'kelas' => $kelas,
            'mahasiswa' => $mahasiswa,
            'total_pertemuan' => $totalPertemuan,
            'hadir_count' => $hadirCount,
            'izin_count' => $izinCount,
            'tidak_hadir_count' => $tidakHadirCount,
            'absensi_persen' => $absensiPersen,
            'absensi_details' => $absensiDetails,
            'total_tugas' => $totalTugas,
            'tugas_selesai_count' => $tugasSelesaiCount,
            'avg_tugas' => $avgTugas,
            'tugas_details' => $tugasDetails,
            'total_kuis' => $totalKuis,
            'kuis_selesai_count' => $kuisSelesaiCount,
            'kuis_lulus_count' => $kuisLulusCount,
            'kuis_gagal_count' => $kuisGagalCount,
            'avg_kuis' => $avgKuis,
            'kuis_details' => $kuisDetails,
            'skor_kemampuan' => $skorKemampuan,
            'progres_persen' => $progresPersen,
            'selesai_komponen' => $selesaiKomponen,
            'total_komponen' => $totalKomponen,
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'badge_class' => $badgeClass,
        ];
    }
}
