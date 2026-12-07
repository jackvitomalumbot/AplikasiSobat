<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\KuisHasil;
use App\Models\Pertemuan;
use App\Models\TugasSubmission;
use App\Services\RecommendationService;

class MahasiswaDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $enrolledKelasIds = $user->enrollments()->where('payment_status', 'paid')->pluck('kelas_id');

        // Completed active-class quizzes evaluated against each quiz's individual KKM
        $completedResults = KuisHasil::where('mahasiswa_id', $user->id)
            ->whereNotNull('waktu_selesai')
            ->whereHas('kuis', fn($q) => $q->where('is_active', true)->whereIn('kelas_id', $enrolledKelasIds))
            ->with(['kuis.kelas', 'kuis.pertemuan'])
            ->latest('waktu_selesai')
            ->get();

        $failedResults = $completedResults->filter(
            fn($hasil) => $hasil->nilai !== null && $hasil->nilai < $hasil->kuis->effectiveKkm()
        )->values();

        $peringatanKuis = collect();
        if ($failedResults->isNotEmpty()) {
            $recommendationService = new RecommendationService();
            $peringatanKuis = $failedResults->map(function ($hasil) use ($recommendationService) {
                return [
                    'hasil' => $hasil,
                    'kuis' => $hasil->kuis,
                    'kkm' => $hasil->kuis->effectiveKkm(),
                    'modul_utama' => $hasil->kuis->pertemuan,
                    'rekomendasi_modul' => $recommendationService->recommend($hasil->kuis, 3),
                ];
            });
        }

        // Get upcoming deadlines
        $deadlines = Pertemuan::whereIn('kelas_id', $enrolledKelasIds)
            ->where('tipe', 'tugas')
            ->where('deadline', '>=', now())
            ->orderBy('deadline')
            ->with('kelas')
            ->take(10)
            ->get();

        // Get all tasks with submission status
        $allTugas = Pertemuan::whereIn('kelas_id', $enrolledKelasIds)
            ->where('tipe', 'tugas')
            ->with(['kelas', 'tugasSubmissions' => fn($q) => $q->where('mahasiswa_id', $user->id)])
            ->orderBy('deadline', 'desc')
            ->get();

        return view('mahasiswa.dashboard', compact('deadlines', 'allTugas', 'peringatanKuis'));
    }
}
