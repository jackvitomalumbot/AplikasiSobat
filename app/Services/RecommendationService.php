<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KuisHasil;
use App\Models\Pertemuan;

class RecommendationService
{
    /**
     * Indonesian & English stopwords to exclude from TF-IDF weighting.
     */
    private array $stopwords = [
        'dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'adalah',
        'ini', 'itu', 'atau', 'juga', 'tidak', 'akan', 'sudah', 'bisa', 'ada',
        'oleh', 'setelah', 'tentang', 'dalam', 'serta', 'antara', 'dapat', 'telah',
        'secara', 'lebih', 'karena', 'hal', 'saat', 'harus', 'maka', 'agar',
        'seperti', 'yaitu', 'bahwa', 'mereka', 'kami', 'kita', 'saya', 'anda',
        'ia', 'dia', 'se', 'ter', 'per', 'ber', 'me', 'nya',
        'bagi', 'melalui', 'sebagai', 'hingga', 'maupun', 'namun', 'tetapi',
        'sedangkan', 'apabila', 'jika', 'ketika', 'suatu', 'setiap', 'semua',
        'para', 'tersebut', 'berupa', 'yakni', 'sangat', 'begitu', 'masing',
        'berbagai', 'beberapa', 'merupakan', 'melakukan', 'dilakukan', 'menjadi',
        'terhadap', 'memiliki', 'memberikan', 'menggunakan', 'berdasarkan',
        'the', 'and', 'of', 'to', 'in', 'a', 'is', 'for', 'with', 'on', 'at',
    ];

    /**
     * Get Top-N recommended pertemuan within the same class based on quiz failure profile.
     *
     * @param Kuis $kuis The quiz the student failed
     * @param int  $topN Number of recommendations to return
     * @return array     Array of ['pertemuan' => Pertemuan, 'similarity' => float]
     */
    public function recommend(Kuis $kuis, int $topN = 5): array
    {
        $kuis->loadMissing('kelas');
        $kelas = $kuis->kelas;
        if (!$kelas) {
            return [];
        }

        $profileText = implode(' ', [
            $kuis->judul ?? '',
            $kuis->deskripsi ?? '',
            $kelas->nama_kelas ?? '',
            $kelas->deskripsi ?? '',
        ]);

        $pertemuanList = Pertemuan::where('kelas_id', $kelas->id)
            ->where('tipe', 'pertemuan')
            ->get();

        $ranked = $this->rankByTfIdfCosine(
            $profileText,
            $pertemuanList,
            fn(Pertemuan $p) => implode(' ', [$p->judul ?? '', $p->deskripsi ?? '']),
            $topN
        );

        return array_map(fn($row) => [
            'pertemuan' => $row['item'],
            'similarity' => $row['similarity'],
        ], $ranked);
    }

    /**
     * Recommend other active classes with similar subject matter based on the failed quiz,
     * its class context, and each candidate class's quizzes and modules (pertemuan).
     *
     * @param Kuis     $kuis        The failed quiz
     * @param int|null $mahasiswaId Optional student ID to flag already-enrolled classes
     * @param int      $topN        Maximum number of similar classes to return
     * @return array                Array of ['kelas', 'similarity', 'matched_modules', 'is_enrolled', 'modul_count', 'kuis_count']
     */
    public function recommendSimilarClasses(Kuis $kuis, ?int $mahasiswaId = null, int $topN = 4): array
    {
        $kuis->loadMissing(['soal', 'kelas']);
        $currentKelas = $kuis->kelas;
        if (!$currentKelas) {
            return [];
        }

        // Build query profile from failed quiz metadata, quiz questions, and current class info
        $soalTexts = $kuis->soal->pluck('pertanyaan')->implode(' ');
        $queryText = implode(' ', [
            $kuis->judul ?? '',
            $kuis->deskripsi ?? '',
            $soalTexts,
            $currentKelas->nama_kelas ?? '',
            $currentKelas->deskripsi ?? '',
        ]);

        // Fetch other active classes along with their pengajar, modules, and quizzes
        $candidateClasses = Kelas::where('is_active', true)
            ->where('id', '!=', $currentKelas->id)
            ->with([
                'pengajar',
                'pertemuan' => fn($q) => $q->where('tipe', 'pertemuan'),
                'kuis' => fn($q) => $q->where('is_active', true),
            ])
            ->get();

        if ($candidateClasses->isEmpty()) {
            return [];
        }

        // Rank candidate classes using combined text: class info + all modules + all quizzes
        $ranked = $this->rankByTfIdfCosine(
            $queryText,
            $candidateClasses,
            fn(Kelas $cand) => $this->buildClassCorpusText($cand),
            $candidateClasses->count()
        );

        // Filter to classes with positive similarity so unrelated classes are excluded
        $relevant = array_values(array_filter($ranked, fn($row) => $row['similarity'] > 0));
        $topClasses = array_slice($relevant, 0, $topN);

        if (empty($topClasses)) {
            return [];
        }

        $enrolledIds = [];
        if ($mahasiswaId !== null) {
            $enrolledIds = Enrollment::where('mahasiswa_id', $mahasiswaId)
                ->where('payment_status', 'paid')
                ->pluck('kelas_id')
                ->all();
        }

        // For each recommended class, also rank its modules against the failed quiz
        return array_map(function ($row) use ($queryText, $enrolledIds) {
            /** @var Kelas $candKelas */
            $candKelas = $row['item'];
            $matchedModules = $this->rankByTfIdfCosine(
                $queryText,
                $candKelas->pertemuan,
                fn(Pertemuan $p) => implode(' ', [$p->judul ?? '', $p->deskripsi ?? '']),
                3
            );

            return [
                'kelas' => $candKelas,
                'similarity' => $row['similarity'],
                'matched_modules' => array_values(array_filter(
                    array_map(fn($m) => [
                        'pertemuan' => $m['item'],
                        'similarity' => $m['similarity'],
                    ], $matchedModules),
                    fn($m) => $m['similarity'] > 0
                )),
                'is_enrolled' => in_array($candKelas->id, $enrolledIds, true),
                'modul_count' => $candKelas->pertemuan->count(),
                'kuis_count' => $candKelas->kuis->count(),
            ];
        }, $topClasses);
    }

    /**
     * Recommend non-enrolled classes for a student based on all quizzes they failed (< KKM).
     * When $kkm is null, each quiz is evaluated against its own configured KKM.
     *
     * @return array{failed_quizzes: \Illuminate\Support\Collection, recommendations: array}
     */
    public function recommendSimilarClassesForStudent(int $mahasiswaId, ?float $kkm = null, int $topN = 3): array
    {
        $failedResults = KuisHasil::where('mahasiswa_id', $mahasiswaId)
            ->whereNotNull('waktu_selesai')
            ->whereHas('kuis', fn($q) => $q->where('is_active', true))
            ->with(['kuis.kelas', 'kuis.soal'])
            ->latest('waktu_selesai')
            ->get()
            ->filter(function ($hasil) use ($kkm) {
                if (!$hasil->kuis || $hasil->nilai === null) {
                    return false;
                }
                $threshold = $kkm ?? $hasil->kuis->effectiveKkm();
                return $hasil->nilai < $threshold;
            })
            ->values();

        if ($failedResults->isEmpty()) {
            return ['failed_quizzes' => collect(), 'recommendations' => []];
        }

        $enrolledIds = Enrollment::where('mahasiswa_id', $mahasiswaId)
            ->pluck('kelas_id')
            ->all();

        $candidateClasses = Kelas::where('is_active', true)
            ->whereNotIn('id', $enrolledIds)
            ->with([
                'pengajar',
                'pertemuan' => fn($q) => $q->where('tipe', 'pertemuan'),
                'kuis' => fn($q) => $q->where('is_active', true),
            ])
            ->get();

        if ($candidateClasses->isEmpty()) {
            return ['failed_quizzes' => $failedResults, 'recommendations' => []];
        }

        // Aggregate weakness query text from all failed quizzes & their class contexts
        $queryParts = [];
        foreach ($failedResults as $res) {
            if (!$res->kuis) {
                continue;
            }
            $queryParts[] = $res->kuis->judul ?? '';
            $queryParts[] = $res->kuis->deskripsi ?? '';
            $queryParts[] = $res->kuis->soal->pluck('pertanyaan')->implode(' ');
            $queryParts[] = $res->kuis->kelas->nama_kelas ?? '';
            $queryParts[] = $res->kuis->kelas->deskripsi ?? '';
        }
        $queryText = implode(' ', $queryParts);

        $ranked = $this->rankByTfIdfCosine(
            $queryText,
            $candidateClasses,
            fn(Kelas $cand) => $this->buildClassCorpusText($cand),
            $candidateClasses->count()
        );

        $relevant = array_slice(
            array_values(array_filter($ranked, fn($row) => $row['similarity'] > 0)),
            0,
            $topN
        );

        $recommendations = array_map(function ($row) use ($queryText) {
            /** @var Kelas $candKelas */
            $candKelas = $row['item'];
            $matchedModules = $this->rankByTfIdfCosine(
                $queryText,
                $candKelas->pertemuan,
                fn(Pertemuan $p) => implode(' ', [$p->judul ?? '', $p->deskripsi ?? '']),
                2
            );

            return [
                'kelas' => $candKelas,
                'similarity' => $row['similarity'],
                'matched_modules' => array_values(array_filter(
                    array_map(fn($m) => [
                        'pertemuan' => $m['item'],
                        'similarity' => $m['similarity'],
                    ], $matchedModules),
                    fn($m) => $m['similarity'] > 0
                )),
                'modul_count' => $candKelas->pertemuan->count(),
                'kuis_count' => $candKelas->kuis->count(),
            ];
        }, $relevant);

        return [
            'failed_quizzes' => $failedResults,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Combine a class's title, description, all modules (pertemuan), and all quizzes into one document.
     */
    private function buildClassCorpusText(Kelas $kelas): string
    {
        $parts = [
            $kelas->nama_kelas ?? '',
            $kelas->deskripsi ?? '',
        ];

        foreach ($kelas->pertemuan as $pertemuan) {
            $parts[] = $pertemuan->judul ?? '';
            $parts[] = $pertemuan->deskripsi ?? '';
        }

        foreach ($kelas->kuis as $kuis) {
            $parts[] = $kuis->judul ?? '';
            $parts[] = $kuis->deskripsi ?? '';
        }

        return implode(' ', $parts);
    }

    /**
     * Core TF-IDF + Cosine Similarity ranker shared across module and class recommendations.
     *
     * @return array<int, array{item: mixed, similarity: float}>
     */
    private function rankByTfIdfCosine(string $queryText, iterable $items, callable $textExtractor, int $topN): array
    {
        $itemList = [];
        foreach ($items as $item) {
            $itemList[] = $item;
        }

        if (empty($itemList)) {
            return [];
        }

        // Corpus: Document-0 = query profile, Document-1..N = candidate items
        $corpus = [];
        $corpus[] = $this->preprocess($queryText);

        foreach ($itemList as $item) {
            $corpus[] = $this->preprocess((string) $textExtractor($item));
        }

        // Build shared vocabulary
        $vocab = [];
        foreach ($corpus as $tokens) {
            foreach ($tokens as $token) {
                $vocab[$token] = true;
            }
        }
        $vocabList = array_keys($vocab);

        if (empty($vocabList)) {
            return [];
        }

        // Calculate IDF(t, D) = log(N / df(t))
        $totalDocs = count($corpus);
        $idf = [];
        foreach ($vocabList as $term) {
            $df = 0;
            foreach ($corpus as $tokens) {
                if (in_array($term, $tokens, true)) {
                    $df++;
                }
            }
            $idf[$term] = $df > 0 ? log($totalDocs / $df) : 0.0;
        }

        // Calculate TF-IDF vectors for every document
        $vectors = [];
        foreach ($corpus as $docIndex => $tokens) {
            $totalTokens = count($tokens);
            $vector = [];
            if ($totalTokens === 0) {
                foreach ($vocabList as $term) {
                    $vector[$term] = 0.0;
                }
            } else {
                $freq = array_count_values($tokens);
                foreach ($vocabList as $term) {
                    $tf = ($freq[$term] ?? 0) / $totalTokens;
                    $vector[$term] = $tf * $idf[$term];
                }
            }
            $vectors[$docIndex] = $vector;
        }

        // Compute Cosine Similarity between query vector (index 0) and each candidate
        $queryVector = $vectors[0];
        $results = [];

        foreach ($itemList as $i => $item) {
            $similarity = $this->cosineSimilarity($queryVector, $vectors[$i + 1]);
            $results[] = [
                'item' => $item,
                'similarity' => round($similarity, 4),
            ];
        }

        usort($results, fn($a, $b) => $b['similarity'] <=> $a['similarity']);

        return array_slice($results, 0, $topN);
    }

    /**
     * Preprocess text: lowercase, remove punctuation, tokenize, remove stopwords.
     */
    private function preprocess(string $text): array
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^a-z0-9\s]/u', ' ', $text);
        $tokens = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter($tokens, function ($token) {
            return strlen($token) >= 2 && !in_array($token, $this->stopwords, true);
        }));
    }

    /**
     * Calculate Cosine Similarity between two TF-IDF vectors: (A · B) / (||A|| × ||B||).
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $term => $valA) {
            $valB = $b[$term] ?? 0.0;
            $dot += $valA * $valB;
            $normA += $valA * $valA;
            $normB += $valB * $valB;
        }

        foreach ($b as $term => $valB) {
            if (!isset($a[$term])) {
                $normB += $valB * $valB;
            }
        }

        $denom = sqrt($normA) * sqrt($normB);

        return $denom > 0 ? $dot / $denom : 0.0;
    }
}
