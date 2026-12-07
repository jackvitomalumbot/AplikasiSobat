<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KuisHasil;
use App\Models\KuisJawaban;
use App\Models\KuisSoal;
use App\Models\MahasiswaDetail;
use App\Models\PengajarDetail;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Seeder;

class RecommendationDummySeeder extends Seeder
{
    public function run(): void
    {
        // Find or create a pengajar
        $pengajar = User::where('role', 'pengajar')->first();
        if (!$pengajar) {
            $pengajar = User::create([
                'nama' => 'Dr. Timotius',
                'email' => 'timotius@sobatmedis.test',
                'password' => 'password',
                'role' => 'pengajar',
                'email_verified_at' => now(),
            ]);
            PengajarDetail::create([
                'user_id' => $pengajar->id,
                'spesialisasi' => 'Anatomi & Fisiologi',
                'bio' => 'Tutor kelas Sobat Medis.',
            ]);
        }

        // Find or create a mahasiswa
        $mahasiswa = User::where('email', 'ahmad@student.ui.ac.id')->first()
            ?? User::where('role', 'mahasiswa')->first();

        if (!$mahasiswa) {
            $mahasiswa = User::create([
                'nama' => 'Ahmad Fauzi',
                'email' => 'ahmad@student.ui.ac.id',
                'password' => 'password',
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]);
            MahasiswaDetail::create([
                'user_id' => $mahasiswa->id,
                'universitas' => 'Universitas Indonesia',
                'nim' => '2101001',
            ]);
        }

        // Idempotent class creation
        $kelas = Kelas::firstOrCreate(
            ['nama_kelas' => 'Anatomi dan Fisiologi Dasar Manusia'],
            [
                'pengajar_id' => $pengajar->id,
                'deskripsi' => 'Mata kuliah yang membahas struktur anatomi tubuh manusia, sistem organ, fisiologi dasar, homeostasis, serta mekanisme kerja organ utama termasuk jantung, paru-paru, ginjal, hati, dan sistem saraf.',
                'harga' => 0,
                'is_active' => true,
            ]
        );

        // Ensure mahasiswa is enrolled with paid status
        Enrollment::firstOrCreate(
            ['mahasiswa_id' => $mahasiswa->id, 'kelas_id' => $kelas->id],
            ['payment_status' => 'paid', 'payment_id' => 'SEED-REC-001']
        );

        // Seed 8 pertemuan with distinct medical topics
        $pertemuanData = [
            [
                'judul' => 'Pengantar Anatomi dan Terminologi Medis',
                'deskripsi' => 'Membahas dasar-dasar anatomi manusia, posisi anatomi standar, bidang tubuh (sagital, koronal, transversal), istilah arah dan lokasi (superior, inferior, anterior, posterior, medial, lateral), serta terminologi medis dasar yang digunakan dalam ilmu kedokteran.',
            ],
            [
                'judul' => 'Sistem Kardiovaskular dan Sirkulasi Darah',
                'deskripsi' => 'Membahas anatomi jantung (atrium, ventrikel, katup), pembuluh darah (arteri, vena, kapiler), mekanisme pompa jantung, siklus jantung, tekanan darah, sirkulasi pulmonal dan sistemik, serta penyakit kardiovaskular umum seperti hipertensi dan aterosklerosis.',
            ],
            [
                'judul' => 'Sistem Respirasi dan Pertukaran Gas',
                'deskripsi' => 'Membahas anatomi saluran pernapasan (hidung, faring, laring, trakea, bronkus, paru-paru), mekanisme ventilasi (inspirasi dan ekspirasi), pertukaran gas di alveoli, transportasi oksigen dan karbon dioksida, serta gangguan respirasi seperti asma dan pneumonia.',
            ],
            [
                'judul' => 'Sistem Pencernaan dan Metabolisme Nutrisi',
                'deskripsi' => 'Membahas anatomi saluran pencernaan (mulut, esofagus, lambung, usus halus, usus besar), organ aksesoris (hati, pankreas, kandung empedu), proses pencernaan mekanik dan kimiawi, absorpsi nutrisi, metabolisme karbohidrat, protein, dan lemak.',
            ],
            [
                'judul' => 'Sistem Saraf Pusat dan Perifer',
                'deskripsi' => 'Membahas anatomi otak (serebrum, serebelum, batang otak), medula spinalis, sistem saraf pusat dan perifer, neuron dan sinaps, transmisi impuls saraf, sistem saraf otonom (simpatis dan parasimpatis), serta refleks.',
            ],
            [
                'judul' => 'Sistem Muskuloskeletal dan Biomekanika',
                'deskripsi' => 'Membahas anatomi tulang (aksial dan apendikuler), sendi (sinovial, kartilago, fibrosa), otot rangka, mekanisme kontraksi otot, biomekanika gerakan, fraktur, osteoporosis, dan rehabilitasi muskuloskeletal.',
            ],
            [
                'judul' => 'Sistem Endokrin dan Regulasi Hormon',
                'deskripsi' => 'Membahas kelenjar endokrin (hipofisis, tiroid, paratiroid, adrenal, pankreas endokrin), hormon dan mekanisme aksinya, umpan balik negatif dan positif, regulasi metabolisme, diabetes mellitus, dan gangguan tiroid.',
            ],
            [
                'judul' => 'Sistem Urogenital dan Keseimbangan Cairan',
                'deskripsi' => 'Membahas anatomi ginjal (nefron, glomerulus, tubulus), proses filtrasi, reabsorpsi, dan sekresi, pembentukan urin, keseimbangan cairan dan elektrolit, pengaturan pH darah, gagal ginjal, dan dialisis.',
            ],
        ];

        $pertemuanMap = [];
        foreach ($pertemuanData as $index => $data) {
            $pertemuanMap[$data['judul']] = Pertemuan::firstOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => $data['judul']],
                [
                    'deskripsi' => $data['deskripsi'],
                    'tanggal' => now()->addDays($index * 7),
                    'tipe' => 'pertemuan',
                ]
            );
        }

        // 1. Kuis Sistem Kardiovaskular (Gagal KKM: 40.0 -> Rekomendasi Tampil)
        $kuis1 = Kuis::updateOrCreate(
            ['kelas_id' => $kelas->id, 'judul' => 'Kuis Sistem Kardiovaskular dan Jantung'],
            [
                'pertemuan_id' => $pertemuanMap['Sistem Kardiovaskular dan Sirkulasi Darah']->id,
                'deskripsi' => 'Evaluasi pemahaman tentang anatomi jantung, sirkulasi darah, pembuluh darah, tekanan darah, dan penyakit kardiovaskular',
                'durasi_menit' => 30,
                'is_active' => true,
                'acak_soal' => false,
            ]
        );

        $soalKardio = [
            ['nomor' => 1, 'pertanyaan' => 'Ruang jantung yang memompa darah ke seluruh tubuh melalui aorta adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Atrium kanan', 'opsi_b' => 'Atrium kiri', 'opsi_c' => 'Ventrikel kanan', 'opsi_d' => 'Ventrikel kiri', 'jawaban_benar' => 'D'],
            ['nomor' => 2, 'pertanyaan' => 'Tekanan darah normal pada orang dewasa sehat adalah sekitar...', 'tipe' => 'pilihan_ganda', 'opsi_a' => '90/60 mmHg', 'opsi_b' => '120/80 mmHg', 'opsi_c' => '140/90 mmHg', 'opsi_d' => '160/100 mmHg', 'jawaban_benar' => 'B'],
            ['nomor' => 3, 'pertanyaan' => 'Pembuluh darah yang membawa darah kaya oksigen dari paru-paru ke jantung adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Arteri pulmonalis', 'opsi_b' => 'Vena cava', 'opsi_c' => 'Vena pulmonalis', 'opsi_d' => 'Aorta', 'jawaban_benar' => 'C'],
            ['nomor' => 4, 'pertanyaan' => 'Aterosklerosis adalah kondisi yang disebabkan oleh...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Penumpukan plak lemak di dinding arteri', 'opsi_b' => 'Peradangan pada vena', 'opsi_c' => 'Penyumbatan kapiler oleh sel darah merah', 'opsi_d' => 'Kebocoran katup jantung', 'jawaban_benar' => 'A'],
            ['nomor' => 5, 'pertanyaan' => 'Fase jantung saat ventrikel berkontraksi dan memompa darah keluar disebut...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Diastol', 'opsi_b' => 'Sistol', 'opsi_c' => 'Bradikardi', 'opsi_d' => 'Takikardi', 'jawaban_benar' => 'B'],
        ];

        $this->seedQuizWithAnswers($kuis1, $mahasiswa, $soalKardio, ['D', 'B', 'A', 'B', 'A'], 40.0, 2);

        // 2. Kuis Sistem Saraf (Gagal KKM: 33.3 -> Rekomendasi Tampil)
        $kuis2 = Kuis::updateOrCreate(
            ['kelas_id' => $kelas->id, 'judul' => 'Kuis Sistem Saraf dan Neurofisiologi'],
            [
                'pertemuan_id' => $pertemuanMap['Sistem Saraf Pusat dan Perifer']->id,
                'deskripsi' => 'Evaluasi pemahaman tentang anatomi otak, medula spinalis, neuron, sinaps, dan sistem saraf otonom',
                'durasi_menit' => 30,
                'is_active' => true,
                'acak_soal' => false,
            ]
        );

        $soalSaraf = [
            ['nomor' => 1, 'pertanyaan' => 'Bagian otak yang bertanggung jawab atas koordinasi gerakan motorik halus adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Serebrum', 'opsi_b' => 'Serebelum', 'opsi_c' => 'Batang otak', 'opsi_d' => 'Hipotalamus', 'jawaban_benar' => 'B'],
            ['nomor' => 2, 'pertanyaan' => 'Neurotransmitter utama pada sinaps neuromuskular adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Dopamin', 'opsi_b' => 'Serotonin', 'opsi_c' => 'Asetilkolin', 'opsi_d' => 'GABA', 'jawaban_benar' => 'C'],
            ['nomor' => 3, 'pertanyaan' => 'Sistem saraf simpatis berfungsi untuk...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Memperlambat detak jantung', 'opsi_b' => 'Respons fight or flight', 'opsi_c' => 'Meningkatkan pencernaan', 'opsi_d' => 'Mempersempit pupil mata', 'jawaban_benar' => 'B'],
        ];

        $this->seedQuizWithAnswers($kuis2, $mahasiswa, $soalSaraf, ['B', 'A', 'C'], 33.3, 1);

        // 3. Kuis Sistem Respirasi (Belum dikerjakan -> bisa dicoba langsung di browser!)
        $kuis3 = Kuis::updateOrCreate(
            ['kelas_id' => $kelas->id, 'judul' => 'Kuis Sistem Respirasi dan Pernapasan'],
            [
                'pertemuan_id' => $pertemuanMap['Sistem Respirasi dan Pertukaran Gas']->id,
                'deskripsi' => 'Evaluasi pemahaman mengenai saluran pernapasan, trakea, bronkus, paru-paru, mekanisme ventilasi inspirasi ekspirasi, dan pertukaran gas di alveoli',
                'durasi_menit' => 30,
                'is_active' => true,
                'acak_soal' => false,
            ]
        );

        $soalRespirasi = [
            ['nomor' => 1, 'pertanyaan' => 'Tempat utama terjadinya pertukaran gas oksigen dan karbon dioksida di paru-paru adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Trakea', 'opsi_b' => 'Bronkus', 'opsi_c' => 'Alveoli', 'opsi_d' => 'Laring', 'jawaban_benar' => 'C'],
            ['nomor' => 2, 'pertanyaan' => 'Otot utama yang berkontraksi saat proses inspirasi normal adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Diafragma', 'opsi_b' => 'Otot rectus abdominis', 'opsi_c' => 'Otot trapezius', 'opsi_d' => 'Otot deltoid', 'jawaban_benar' => 'A'],
            ['nomor' => 3, 'pertanyaan' => 'Gangguan pernapasan berupa penyempitan saluran bronkus yang bersifat reversibel disebut...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Pneumonia', 'opsi_b' => 'Asma', 'opsi_c' => 'Emfisema', 'opsi_d' => 'Tuberkulosis', 'jawaban_benar' => 'B'],
            ['nomor' => 4, 'pertanyaan' => 'Sebagian besar oksigen dalam darah diangkut dalam bentuk berikatan dengan...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Albumin', 'opsi_b' => 'Hemoglobin', 'opsi_c' => 'Fibrinogen', 'opsi_d' => 'Trombosit', 'jawaban_benar' => 'B'],
        ];

        foreach ($soalRespirasi as $s) {
            KuisSoal::firstOrCreate(
                ['kuis_id' => $kuis3->id, 'nomor' => $s['nomor']],
                $s
            );
        }

        // 4. Kuis Pengantar Anatomi (Lulus KKM: 100.0 -> Rekomendasi TIDAK tampil)
        $kuis4 = Kuis::updateOrCreate(
            ['kelas_id' => $kelas->id, 'judul' => 'Kuis Pengantar Anatomi dan Terminologi Medis'],
            [
                'pertemuan_id' => $pertemuanMap['Pengantar Anatomi dan Terminologi Medis']->id,
                'deskripsi' => 'Evaluasi pemahaman posisi anatomi standar, bidang tubuh sagital koronal transversal, dan istilah arah kedokteran',
                'durasi_menit' => 20,
                'is_active' => true,
                'acak_soal' => false,
            ]
        );

        $soalAnatomi = [
            ['nomor' => 1, 'pertanyaan' => 'Bidang tubuh yang membagi tubuh menjadi bagian kanan dan kiri adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Sagital', 'opsi_b' => 'Koronal', 'opsi_c' => 'Transversal', 'opsi_d' => 'Oblique', 'jawaban_benar' => 'A'],
            ['nomor' => 2, 'pertanyaan' => 'Istilah anatomi yang berarti lebih dekat ke permukaan tubuh adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Profunda', 'opsi_b' => 'Superfisial', 'opsi_c' => 'Distal', 'opsi_d' => 'Proksimal', 'jawaban_benar' => 'B'],
        ];

        $this->seedQuizWithAnswers($kuis4, $mahasiswa, $soalAnatomi, ['A', 'B'], 100.0, 2);

        // 5-8. Ready-to-take quizzes for all remaining modules in Anatomi dan Fisiologi Dasar Manusia
        $this->seedTestingQuizzesForAhmad($kelas, $mahasiswa, $pertemuanMap);

        // Seed additional classes with similar medical subjects (modules + quizzes)
        // for cross-class Content-Based Filtering recommendations
        $this->seedSimilarMedicalClasses($pengajar);

        $this->command?->info('Dummy data for recommendation system seeded!');
        $this->command?->info("   Kelas      : {$kelas->nama_kelas} (ID: {$kelas->id})");
        $this->command?->info("   Pertemuan  : 8 topik medis");
        $this->command?->info("   Kuis #1-4  : Kuis historis (3 gagal, 1 lulus)");
        $this->command?->info("   Kuis #5-9  : 5 kuis baru siap dikerjakan Ahmad (Pencernaan, Muskuloskeletal, Endokrin, Urogenital, Patologi Sistemik)");
        $this->command?->info("   Kelas Serupa: 7 kelas medis tambahan beserta modul & kuis");
        $this->command?->info("   Mahasiswa  : {$mahasiswa->email} / password");
    }

    private function seedTestingQuizzesForAhmad(Kelas $kelas, User $mahasiswa, array $pertemuanMap): void
    {
        $readyQuizzes = [
            [
                'modul' => 'Sistem Pencernaan dan Metabolisme Nutrisi',
                'judul' => 'Kuis Sistem Pencernaan dan Metabolisme Nutrisi',
                'deskripsi' => 'Evaluasi pemahaman mengenai saluran pencernaan mulut esofagus lambung usus halus usus besar, hati pankreas, pencernaan mekanik kimiawi, serta metabolisme karbohidrat protein lemak.',
                'durasi_menit' => 25,
                'soal' => [
                    ['nomor' => 1, 'pertanyaan' => 'Organ aksesoris sistem pencernaan yang menghasilkan empedu untuk mengemulsikan lemak adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Lambung', 'opsi_b' => 'Hati', 'opsi_c' => 'Limpa', 'opsi_d' => 'Ginjal', 'jawaban_benar' => 'B'],
                    ['nomor' => 2, 'pertanyaan' => 'Penyerapan (absorpsi) sebagian besar sari makanan dan nutrisi terjadi di...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Esofagus', 'opsi_b' => 'Lambung', 'opsi_c' => 'Usus halus', 'opsi_d' => 'Usus besar', 'jawaban_benar' => 'C'],
                    ['nomor' => 3, 'pertanyaan' => 'Enzim amilase di dalam mulut berfungsi memecah karbohidrat kompleks menjadi...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Maltosa', 'opsi_b' => 'Asam amino', 'opsi_c' => 'Asam lemak', 'opsi_d' => 'Gliserol', 'jawaban_benar' => 'A'],
                    ['nomor' => 4, 'pertanyaan' => 'Organ yang menghasilkan enzim pencernaan lipase, tripsin, dan amilase ke usus halus adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Pankreas', 'opsi_b' => 'Esofagus', 'opsi_c' => 'Sekum', 'opsi_d' => 'Rektum', 'jawaban_benar' => 'A'],
                ],
            ],
            [
                'modul' => 'Sistem Muskuloskeletal dan Biomekanika',
                'judul' => 'Kuis Sistem Muskuloskeletal dan Biomekanika',
                'deskripsi' => 'Evaluasi pemahaman mengenai anatomi tulang aksial dan apendikuler, sendi sinovial kartilago fibrosa, otot rangka, kontraksi otot, biomekanika gerakan, fraktur, dan osteoporosis.',
                'durasi_menit' => 25,
                'soal' => [
                    ['nomor' => 1, 'pertanyaan' => 'Jenis sendi yang memiliki rongga sinovial dan memungkinkan pergerakan bebas seperti pada bahu dan lutut adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Sendi fibrosa', 'opsi_b' => 'Sendi kartilago', 'opsi_c' => 'Sendi sinovial', 'opsi_d' => 'Sutura tengkorak', 'jawaban_benar' => 'C'],
                    ['nomor' => 2, 'pertanyaan' => 'Penurunan kepadatan massa tulang yang meningkatkan risiko fraktur disebut...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Osteoporosis', 'opsi_b' => 'Artritis', 'opsi_c' => 'Tendinitis', 'opsi_d' => 'Distrofi otot', 'jawaban_benar' => 'A'],
                    ['nomor' => 3, 'pertanyaan' => 'Protein kontraktil utama pada otot rangka yang saling bergeser saat kontraksi otot adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Kolagen dan elastin', 'opsi_b' => 'Aktin dan miosin', 'opsi_c' => 'Keratin dan fibrin', 'opsi_d' => 'Albumin dan globulin', 'jawaban_benar' => 'B'],
                    ['nomor' => 4, 'pertanyaan' => 'Rangka aksial tubuh manusia terdiri atas tulang tengkorak, tulang belakang, dan...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Tulang panggul', 'opsi_b' => 'Tulang rusuk dan sternum', 'opsi_c' => 'Tulang femur dan tibia', 'opsi_d' => 'Tulang humerus dan radius', 'jawaban_benar' => 'B'],
                ],
            ],
            [
                'modul' => 'Sistem Endokrin dan Regulasi Hormon',
                'judul' => 'Kuis Sistem Endokrin dan Regulasi Hormon',
                'deskripsi' => 'Evaluasi pemahaman mengenai kelenjar endokrin hipofisis tiroid paratiroid adrenal pankreas endokrin, mekanisme hormon, umpan balik negatif positif, diabetes mellitus, dan gangguan tiroid.',
                'durasi_menit' => 25,
                'soal' => [
                    ['nomor' => 1, 'pertanyaan' => 'Kelenjar endokrin yang dikenal sebagai master gland karena mengatur banyak kelenjar hormon lainnya adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Kelenjar tiroid', 'opsi_b' => 'Kelenjar hipofisis', 'opsi_c' => 'Kelenjar adrenal', 'opsi_d' => 'Kelenjar paratiroid', 'jawaban_benar' => 'B'],
                    ['nomor' => 2, 'pertanyaan' => 'Hormon yang disekresikan oleh sel beta pankreas endokrin untuk menurunkan kadar glukosa darah adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Glukagon', 'opsi_b' => 'Insulin', 'opsi_c' => 'Kortisol', 'opsi_d' => 'Tiroksin', 'jawaban_benar' => 'B'],
                    ['nomor' => 3, 'pertanyaan' => 'Gangguan metabolisme akibat kekurangan atau resistensi insulin yang ditandai hiperglikemia kronis adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Hipotiroidisme', 'opsi_b' => 'Diabetes mellitus', 'opsi_c' => 'Penyakit Addison', 'opsi_d' => 'Akromegali', 'jawaban_benar' => 'B'],
                    ['nomor' => 4, 'pertanyaan' => 'Sebagian besar sekresi hormon dalam tubuh dikendalikan melalui mekanisme homeostasis...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Umpan balik negatif', 'opsi_b' => 'Difusi pasif', 'opsi_c' => 'Filtrasi mekanik', 'opsi_d' => 'Kontraksi refleks', 'jawaban_benar' => 'A'],
                ],
            ],
            [
                'modul' => 'Sistem Urogenital dan Keseimbangan Cairan',
                'judul' => 'Kuis Sistem Urogenital dan Keseimbangan Cairan',
                'deskripsi' => 'Evaluasi pemahaman mengenai anatomi ginjal nefron glomerulus tubulus, filtrasi reabsorpsi sekresi urin, keseimbangan cairan elektrolit pH darah, gagal ginjal, dan dialisis.',
                'durasi_menit' => 25,
                'soal' => [
                    ['nomor' => 1, 'pertanyaan' => 'Unit fungsional terkecil pada ginjal tempat berlangsungnya pembentukan urin adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Alveolus', 'opsi_b' => 'Nefron', 'opsi_c' => 'Neuron', 'opsi_d' => 'Hepatokrit', 'jawaban_benar' => 'B'],
                    ['nomor' => 2, 'pertanyaan' => 'Tahap awal pembentukan urin berupa penyaringan plasma darah di glomerulus disebut...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Filtrasi', 'opsi_b' => 'Reabsorpsi', 'opsi_c' => 'Sekresi', 'opsi_d' => 'Augmentasi', 'jawaban_benar' => 'A'],
                    ['nomor' => 3, 'pertanyaan' => 'Penyerapan kembali glukosa, air, dan elektrolit yang masih dibutuhkan tubuh berlangsung terutama di...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Uretra', 'opsi_b' => 'Kandung kemih', 'opsi_c' => 'Tubulus proksimal', 'opsi_d' => 'Pelvis renalis', 'jawaban_benar' => 'C'],
                    ['nomor' => 4, 'pertanyaan' => 'Terapi pengganti fungsi ginjal untuk membuang sisa metabolisme dan kelebihan cairan pada pasien gagal ginjal adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Dialisis', 'opsi_b' => 'Intubasi', 'opsi_c' => 'Spirometri', 'opsi_d' => 'Angioplasti', 'jawaban_benar' => 'A'],
                ],
            ],
        ];

        foreach ($readyQuizzes as $qData) {
            $kuis = Kuis::updateOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => $qData['judul']],
                [
                    'pertemuan_id' => $pertemuanMap[$qData['modul']]->id,
                    'deskripsi' => $qData['deskripsi'],
                    'durasi_menit' => $qData['durasi_menit'],
                    'is_active' => true,
                    'acak_soal' => false,
                ]
            );

            foreach ($qData['soal'] as $s) {
                KuisSoal::firstOrCreate(
                    ['kuis_id' => $kuis->id, 'nomor' => $s['nomor']],
                    $s
                );
            }
        }

        // Also seed modules + 1 ready-to-take quiz inside Patologi Sistemik (enrolled class #6 if exists)
        $patologi = Kelas::where('nama_kelas', 'Patologi Sistemik')->first();
        if ($patologi) {
            $patologiModules = [
                [
                    'judul' => 'Patologi Kardiovaskular: Hipertensi dan Aterosklerosis',
                    'deskripsi' => 'Membahas kelainan patologis pada jantung, pembuluh darah arteri, pembentukan plak aterosklerosis, hipertensi kronis, dan iskemia miokard.',
                ],
                [
                    'judul' => 'Patologi Sistem Respirasi: Asma dan Pneumonia',
                    'deskripsi' => 'Membahas perubahan jaringan saluran pernapasan bronkus, inflamasi alveoli paru-paru pada pneumonia, dan obstruksi jalan napas pada asma.',
                ],
                [
                    'judul' => 'Patologi Gastrointestinal dan Metabolik',
                    'deskripsi' => 'Membahas gastritis, tukak lambung, sirosis hati, gangguan pankreas, serta mekanisme inflamasi saluran pencernaan.',
                ],
            ];

            $patologiFirst = null;
            foreach ($patologiModules as $idx => $pm) {
                $pModel = Pertemuan::firstOrCreate(
                    ['kelas_id' => $patologi->id, 'judul' => $pm['judul']],
                    [
                        'deskripsi' => $pm['deskripsi'],
                        'tanggal' => now()->addDays(($idx + 2) * 5),
                        'tipe' => 'pertemuan',
                    ]
                );
                if ($idx === 0) $patologiFirst = $pModel;
            }

            $kuisPatologi = Kuis::updateOrCreate(
                ['kelas_id' => $patologi->id, 'judul' => 'Kuis Patologi Kardiovaskular dan Pembuluh Darah'],
                [
                    'pertemuan_id' => $patologiFirst?->id,
                    'deskripsi' => 'Evaluasi patologi penyakit jantung, aterosklerosis arteri, hipertensi kronis, katup jantung, dan sirkulasi darah sistemik.',
                    'durasi_menit' => 25,
                    'is_active' => true,
                    'acak_soal' => false,
                ]
            );

            $soalPatologi = [
                ['nomor' => 1, 'pertanyaan' => 'Penumpukan plak kolesterol dan sel inflamasi pada dinding arteri disebut...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Aterosklerosis', 'opsi_b' => 'Emfisema', 'opsi_c' => 'Gastritis', 'opsi_d' => 'Nefritis', 'jawaban_benar' => 'A'],
                ['nomor' => 2, 'pertanyaan' => 'Tekanan darah tinggi kronis yang membebani ventrikel kiri jantung dikenal sebagai...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Hipotensi', 'opsi_b' => 'Hipertensi', 'opsi_c' => 'Anemia', 'opsi_d' => 'Hipoksia', 'jawaban_benar' => 'B'],
                ['nomor' => 3, 'pertanyaan' => 'Berkurangnya suplai aliran darah kaya oksigen ke otot miokard jantung menyebabkan kondisi...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Iskemia miokard', 'opsi_b' => 'Hipertiroid', 'opsi_c' => 'Osteoporosis', 'opsi_d' => 'Astigmatisme', 'jawaban_benar' => 'A'],
                ['nomor' => 4, 'pertanyaan' => 'Pembuluh darah yang menyalurkan darah langsung menuju otot jantung adalah...', 'tipe' => 'pilihan_ganda', 'opsi_a' => 'Arteri renalis', 'opsi_b' => 'Arteri koroner', 'opsi_c' => 'Vena porta', 'opsi_d' => 'Arteri karotis', 'jawaban_benar' => 'B'],
            ];

            foreach ($soalPatologi as $sp) {
                KuisSoal::firstOrCreate(
                    ['kuis_id' => $kuisPatologi->id, 'nomor' => $sp['nomor']],
                    $sp
                );
            }
        }
    }

    private function seedSimilarMedicalClasses(User $pengajar): void
    {
        $similarClasses = [
            [
                'nama_kelas' => 'Kardiologi Klinis dan Patofisiologi Jantung',
                'harga' => 195000,
                'deskripsi' => 'Kelas lanjutan mengenai anatomi jantung, sirkulasi darah sistemik dan pulmonal, tekanan darah, siklus jantung (sistol dan diastol), serta penatalaksanaan hipertensi dan aterosklerosis.',
                'pertemuan' => [
                    [
                        'judul' => 'Anatomi Katup, Atrium, dan Ventrikel Jantung',
                        'deskripsi' => 'Pendalaman ruang jantung atrium kanan kiri, ventrikel jantung, pembuluh darah aorta, arteri koroner, vena pulmonalis, dan sirkulasi darah.',
                    ],
                    [
                        'judul' => 'Hemodinamika Tekanan Darah dan Siklus Jantung',
                        'deskripsi' => 'Analisis fase sistol dan diastol, curah jantung, regulasi tekanan darah normal 120/80 mmHg, pembuluh kapiler, serta mekanisme pompa jantung.',
                    ],
                    [
                        'judul' => 'Patofisiologi Hipertensi dan Aterosklerosis',
                        'deskripsi' => 'Pembentukan plak lemak di dinding arteri, penyakit kardiovaskular kronis, gagal jantung, dan pencegahan komplikasi pembuluh darah.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Evaluasi Kardiologi dan Sirkulasi Darah',
                        'deskripsi' => 'Kuis mendalam tentang anatomi jantung, katup, ventrikel, tekanan darah, hipertensi, dan aterosklerosis.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Anatomi Kardiorespirasi Terapan',
                'harga' => 185000,
                'deskripsi' => 'Pembahasan terpadu sistem kardiovaskular dan sistem respirasi manusia, mencakup sirkulasi pulmonal antara jantung dan paru-paru, pembuluh darah, serta mekanisme pertukaran gas oksigen.',
                'pertemuan' => [
                    [
                        'judul' => 'Sirkulasi Pulmonal Jantung dan Paru-Paru',
                        'deskripsi' => 'Hubungan fungsional antara atrium ventrikel jantung kanan dengan arteri pulmonalis dan vena pulmonalis menuju jaringan paru-paru.',
                    ],
                    [
                        'judul' => 'Pertukaran Gas Alveoli dan Transportasi Oksigen',
                        'deskripsi' => 'Difusi oksigen dan karbon dioksida di alveoli paru-paru, ikatan hemoglobin darah, serta ventilasi inspirasi ekspirasi diafragma.',
                    ],
                    [
                        'judul' => 'Pemeriksaan Dasar Kardiorespirasi',
                        'deskripsi' => 'Auskultasi suara jantung dan napas, pemantauan tekanan darah, saturasi oksigen darah arteri, dan anatomi toraks.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Kuis Terpadu Kardiovaskular dan Pernapasan',
                        'deskripsi' => 'Uji kompetensi sirkulasi darah jantung-paru, alveoli, hemoglobin, dan pertukaran gas.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Neurologi Dasar dan Fisiologi Saraf',
                'harga' => 210000,
                'deskripsi' => 'Kelas komprehensif mengenai sistem saraf pusat dan perifer, anatomi otak (serebrum, serebelum, batang otak), medula spinalis, neuron, sinaps, dan regulasi saraf otonom.',
                'pertemuan' => [
                    [
                        'judul' => 'Anatomi Otak Serebrum, Serebelum, dan Medula Spinalis',
                        'deskripsi' => 'Struktur otak manusia meliputi serebrum, serebelum untuk koordinasi motorik halus, batang otak, dan jaras medula spinalis.',
                    ],
                    [
                        'judul' => 'Transmisi Impuls Neuron dan Sinaps Neuromuskular',
                        'deskripsi' => 'Mekanisme potensial aksi pada neuron, pelepasan neurotransmitter asetilkolin di celah sinaps, dan penghantaran sinyal saraf.',
                    ],
                    [
                        'judul' => 'Sistem Saraf Otonom Simpatis dan Parasimpatis',
                        'deskripsi' => 'Perbandingan respons fight or flight pada sistem saraf simpatis dan fungsi istirahat sistem saraf parasimpatis serta refleks spinal.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Kuis Neuroanatomi dan Neurofisiologi Klinis',
                        'deskripsi' => 'Evaluasi pemahaman otak, serebelum, medula spinalis, neuron, asetilkolin pada sinaps, dan saraf otonom.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Pulmonologi dan Terapi Pernapasan Klinis',
                'harga' => 175000,
                'deskripsi' => 'Pendalaman sistem respirasi manusia mulai dari saluran pernapasan atas dan bawah, bronkus, trakea, paru-paru, mekanisme ventilasi, hingga tata laksana asma dan pneumonia.',
                'pertemuan' => [
                    [
                        'judul' => 'Anatomi Saluran Pernapasan Trakea hingga Bronkus',
                        'deskripsi' => 'Struktur hidung, faring, laring, trakea, percabangan bronkus, jaringan paru-paru, dan otot diafragma.',
                    ],
                    [
                        'judul' => 'Fisiologi Ventilasi Inspirasi, Ekspirasi, dan Alveoli',
                        'deskripsi' => 'Dinamika tekanan rongga dada selama inspirasi dan ekspirasi serta efisiensi pertukaran gas oksigen di alveoli.',
                    ],
                    [
                        'judul' => 'Gangguan Respirasi Asma, Pneumonia, dan Emfisema',
                        'deskripsi' => 'Diagnosis dan terapi penyempitan bronkus reversibel pada asma serta penanganan infeksi saluran pernapasan dan pneumonia.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Kuis Fisiologi Pernapasan dan Penyakit Paru',
                        'deskripsi' => 'Evaluasi penguasaan saluran pernapasan, alveoli, diafragma, asma, dan pertukaran gas.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Gastroenterologi dan Metabolisme Nutrisi Klinis',
                'harga' => 180000,
                'deskripsi' => 'Kelas komprehensif mengenai sistem pencernaan, saluran gastrointestinal (mulut, esofagus, lambung, usus halus, usus besar), hati, pankreas, enzim pencernaan, dan metabolisme karbohidrat protein lemak.',
                'pertemuan' => [
                    [
                        'judul' => 'Anatomi Saluran Pencernaan dan Organ Aksesoris',
                        'deskripsi' => 'Struktur esofagus, lambung, usus halus untuk absorpsi nutrisi, usus besar, hati penghasil empedu, dan pankreas.',
                    ],
                    [
                        'judul' => 'Enzim Pencernaan Kimiawi dan Absorpsi Nutrisi',
                        'deskripsi' => 'Peran amilase, tripsin, lipase, mekanisme pencernaan mekanik dan kimiawi, serta penyerapan sari makanan.',
                    ],
                    [
                        'judul' => 'Metabolisme Karbohidrat, Protein, dan Lemak',
                        'deskripsi' => 'Pengolahan energi glukosa, asam amino, asam lemak, fungsi hati dan kandung empedu dalam metabolisme.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Evaluasi Pencernaan dan Metabolisme Energi',
                        'deskripsi' => 'Uji pemahaman saluran pencernaan, lambung, usus halus, hati, pankreas, amilase, dan metabolisme nutrisi.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Ortopedi dan Biomekanika Muskuloskeletal',
                'harga' => 200000,
                'deskripsi' => 'Pendalaman sistem muskuloskeletal meliputi tulang aksial dan apendikuler, sendi sinovial, kontraksi otot rangka aktin miosin, biomekanika gerakan, fraktur tulang, dan osteoporosis.',
                'pertemuan' => [
                    [
                        'judul' => 'Anatomi Tulang Aksial, Apendikuler, dan Sendi Sinovial',
                        'deskripsi' => 'Klasifikasi tulang rusuk, sternum, tulang belakang, sendi sinovial kartilago fibrosa, dan stabilitas sendi.',
                    ],
                    [
                        'judul' => 'Mekanisme Kontraksi Otot Rangka dan Biomekanika',
                        'deskripsi' => 'Interaksi filamen aktin dan miosin pada otot rangka, tuas biomekanika gerakan tubuh, dan evaluasi kekuatan otot.',
                    ],
                    [
                        'judul' => 'Fraktur Tulang, Osteoporosis, dan Rehabilitasi',
                        'deskripsi' => 'Diagnosis fraktur, pencegahan penurunan kepadatan tulang osteoporosis, dan pemulihan fungsi muskuloskeletal.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Kuis Anatomi Tulang, Sendi, dan Otot',
                        'deskripsi' => 'Evaluasi tulang aksial apendikuler, sendi sinovial, kontraksi aktin miosin, fraktur, dan osteoporosis.',
                    ],
                ],
            ],
            [
                'nama_kelas' => 'Endokrinologi, Hormon, dan Nefrologi Klinis',
                'harga' => 190000,
                'deskripsi' => 'Pembahasan sistem endokrin (hipofisis, tiroid, paratiroid, adrenal, pankreas endokrin, insulin, diabetes mellitus) serta fisiologi ginjal nefron, filtrasi glomerulus, keseimbangan cairan elektrolit, dan dialisis.',
                'pertemuan' => [
                    [
                        'judul' => 'Kelenjar Endokrin Hipofisis, Tiroid, dan Insulin Pankreas',
                        'deskripsi' => 'Regulasi hormon melalui umpan balik negatif positif, sekresi insulin sel beta pankreas, glukosa darah, dan diabetes mellitus.',
                    ],
                    [
                        'judul' => 'Fisiologi Ginjal Nefron, Filtrasi Glomerulus, dan Tubulus',
                        'deskripsi' => 'Mekanisme filtrasi plasma di glomerulus, reabsorpsi di tubulus proksimal, sekresi, dan pembentukan urin pada nefron.',
                    ],
                    [
                        'judul' => 'Keseimbangan Cairan Elektrolit dan Terapi Dialisis',
                        'deskripsi' => 'Pengaturan pH darah, penanganan gagal ginjal kronis, keseimbangan cairan elektrolit, dan prosedur dialisis.',
                    ],
                ],
                'kuis' => [
                    [
                        'judul' => 'Kuis Regulasi Hormon dan Fungsi Ginjal',
                        'deskripsi' => 'Evaluasi hipofisis, insulin, diabetes mellitus, nefron, filtrasi glomerulus, tubulus proksimal, dan dialisis.',
                    ],
                ],
            ],
        ];

        foreach ($similarClasses as $cls) {
            $k = Kelas::firstOrCreate(
                ['nama_kelas' => $cls['nama_kelas']],
                [
                    'pengajar_id' => $pengajar->id,
                    'deskripsi' => $cls['deskripsi'],
                    'harga' => $cls['harga'],
                    'is_active' => true,
                ]
            );

            $firstPertemuan = null;
            foreach ($cls['pertemuan'] as $idx => $p) {
                $pModel = Pertemuan::firstOrCreate(
                    ['kelas_id' => $k->id, 'judul' => $p['judul']],
                    [
                        'deskripsi' => $p['deskripsi'],
                        'tanggal' => now()->addDays(($idx + 1) * 7),
                        'tipe' => 'pertemuan',
                    ]
                );
                if ($idx === 0) $firstPertemuan = $pModel;
            }

            foreach ($cls['kuis'] as $q) {
                Kuis::updateOrCreate(
                    ['kelas_id' => $k->id, 'judul' => $q['judul']],
                    [
                        'pertemuan_id' => $firstPertemuan?->id,
                        'deskripsi' => $q['deskripsi'],
                        'durasi_menit' => 30,
                        'is_active' => true,
                        'acak_soal' => false,
                    ]
                );
            }
        }
    }

    private function seedQuizWithAnswers(
        Kuis $kuis,
        User $mahasiswa,
        array $soalList,
        array $jawabanMahasiswa,
        float $nilai,
        int $totalBenar
    ): void {
        $soalModels = [];
        foreach ($soalList as $s) {
            $soalModels[] = KuisSoal::firstOrCreate(
                ['kuis_id' => $kuis->id, 'nomor' => $s['nomor']],
                $s
            );
        }

        $totalSoal = count($soalModels);
        $hasil = KuisHasil::updateOrCreate(
            ['kuis_id' => $kuis->id, 'mahasiswa_id' => $mahasiswa->id],
            [
                'total_benar' => $totalBenar,
                'total_poin' => $totalBenar,
                'max_poin' => $totalSoal,
                'nilai' => $nilai,
                'waktu_mulai' => now()->subMinutes(20),
                'waktu_selesai' => now()->subMinutes(5),
            ]
        );

        foreach ($soalModels as $idx => $soal) {
            $jwb = $jawabanMahasiswa[$idx] ?? '';
            $isCorrect = strtoupper($jwb) === strtoupper($soal->jawaban_benar);
            KuisJawaban::updateOrCreate(
                ['kuis_hasil_id' => $hasil->id, 'kuis_soal_id' => $soal->id],
                [
                    'jawaban' => $jwb,
                    'is_correct' => $isCorrect,
                    'poin_didapat' => $isCorrect ? 1 : 0,
                ]
            );
        }
    }
}
