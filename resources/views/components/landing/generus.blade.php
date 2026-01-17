@php
    use App\Models\Generus;
    use Illuminate\Support\Str;

    // Inisialisasi default count
    $counts = [
        'Caberawit' => 0,
        'Pra-Remaja' => 0,
        'Remaja' => 0,
        'Pra-Nikah' => 0,
        'Mahasiswa' => 0
    ];

    try {
        // Ambil data count per jenjang dari database
        $dbCounts = Generus::selectRaw('level, count(*) as total')
            ->groupBy('level')
            ->get();

        // Mapping hasil query ke array $counts dengan normalisasi (Title Case)
        foreach ($dbCounts as $data) {
            $normalizedLevel = match(Str::lower($data->level)) {
                'caberawit' => 'Caberawit',
                'pra-remaja' => 'Pra-Remaja',
                'remaja' => 'Remaja',
                'pra-nikah' => 'Pra-Nikah',
                'mahasiswa' => 'Mahasiswa',
                default => $data->level
            };

            if (isset($counts[$normalizedLevel])) {
                $counts[$normalizedLevel] += $data->total;
            }
        }

    } catch (\Exception $e) {
        // Fallback jika tabel belum ada
    }

    // Gabungkan Mahasiswa ke Pra-Nikah (sesuai instruksi)
    $praNikahTotal = $counts['Pra-Nikah'] + $counts['Mahasiswa'];

    // Data Statistik Final
    $stats = [
        [
            'label' => 'Caberawit',
            'count' => $counts['Caberawit'],
            'icon'  => 'smile',
            'desc'  => 'Usia PAUD - SD'
        ],
        [
            'label' => 'Pra-Remaja',
            'count' => $counts['Pra-Remaja'],
            'icon'  => 'school',
            'desc'  => 'Usia SMP'
        ],
        [
            'label' => 'Remaja',
            'count' => $counts['Remaja'],
            'icon'  => 'users',
            'desc'  => 'Usia SMA'
        ],
        [
            'label' => 'Pra-Nikah',
            'count' => $praNikahTotal,
            'icon'  => 'heart',
            'desc'  => 'Usia Mandiri & Mahasiswa'
        ]
    ];
@endphp

<section class="py-20 bg-zinc-500 relative overflow-hidden text-white">

    <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
        <div class="absolute top-[-10%] right-[-5%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        <div class="absolute bottom-[-10%] left-[-5%] w-96 h-96 bg-purple-600 rounded-full mix-blend-screen filter blur-[100px]"></div>
    </div>

    <div class="container mx-auto px-6 relative z-10">

        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold mb-4">Statistik Jumlah Generus Kediri Barat</h2>
            <p class="text-white max-w-2xl mx-auto">
                Berikut data generasi penerus yang terus kami bina untuk mewujudkan insan yang profesional religius.
            </p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
            @foreach($stats as $stat)
                <div
                    x-data="{ current: 0, target: {{ $stat['count'] }} }"
                    x-intersect.once="
                        let start = 0;
                        let end = target;
                        let duration = 2000; // Durasi animasi 2 detik
                        let startTime = null;

                        const animate = (currentTime) => {
                            if (!startTime) startTime = currentTime;
                            const progress = currentTime - startTime;

                            // Hitung persentase progress (maksimal 1)
                            const percentage = Math.min(progress / duration, 1);

                            // Update angka saat ini (Integer)
                            current = Math.floor(percentage * (end - start) + start);

                            if (progress < duration) {
                                requestAnimationFrame(animate);
                            } else {
                                current = end; // Pastikan angka akhir akurat sesuai target
                            }
                        };
                        requestAnimationFrame(animate);
                    "
                    class="p-6 bg-white/5 border border-white/10 rounded-2xl hover:bg-white/10 transition-all duration-300 group"
                >
                    <div class="w-14 h-14 mx-auto mb-4 bg-primary/20 text-white rounded-xl flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-all duration-300">
                        @if($stat['icon'] == 'smile')
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 0 1-6.364 0M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75 9.168 9 9.375 9s.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Zm5.625 0c0 .414-.168.75-.375.75s-.375-.414-.375-.75.168-.75.375-.75.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Z" />
                            </svg>
                        @elseif($stat['icon'] == 'school')
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.57 50.57 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                            </svg>
                        @elseif($stat['icon'] == 'users')
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>
                        @elseif($stat['icon'] == 'heart')
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                            </svg>
                        @endif
                    </div>

                    <div class="text-4xl font-bold text-white mb-2">
                        <span x-text="current">0</span>+
                    </div>

                    <h3 class="text-lg font-semibold text-white">{{ $stat['label'] }}</h3>
                    <p class="text-xs text-white mt-1">{{ $stat['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
