<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\Program;
use Illuminate\Support\Str;

new
#[Layout('components.layouts.landing')]
#[Title('Program Kerja - PPG Kediri Barat')]
class extends Component {

    #[Computed]
    public function programs()
    {
        // Ambil semua data program
        $programs = Program::all();

        // Daftar urutan kategori yang diinginkan (sesuai PDF/Struktur)
        $orderedCategories = [
            'Kesekretariatan/Umum',
            'Bidang Kurikulum',
            'Bidang Penggalangan Dana',
            'Bidang Sarana Prasarana',
            'Bidang Tenaga Pendidik',
            'Bidang Muda-Mudi',
            'Bidang Olahraga & Seni',
            'Bidang Kemandirian',
            'Bidang Keputrian',
            'Bidang Bimbingan Konseling',
            "Bidang Tahfidz Qur'an"
        ];

        // Grouping data berdasarkan kategori
        $grouped = $programs->groupBy('category');

        // Menyusun ulang urutan group agar sesuai daftar di atas
        $sortedGroups = collect();
        foreach ($orderedCategories as $cat) {
            if ($grouped->has($cat)) {
                $sortedGroups->put($cat, $grouped->get($cat));
            }
        }

        // Masukkan kategori sisa (jika ada yang tidak masuk daftar urutan)
        foreach ($grouped as $key => $value) {
            if (!$sortedGroups->has($key)) {
                $sortedGroups->put($key, $value);
            }
        }

        return $sortedGroups;
    }

    // Helper: Format Tampilan Jadwal (Array Bulan -> Teks)
    public function formatSchedule($scheduleData)
    {
        if (empty($scheduleData) || !is_array($scheduleData)) {
            return 'Tentatif';
        }

        if (count($scheduleData) == 12) {
            return 'Rutin';
        }

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        sort($scheduleData);
        $names = [];
        foreach ($scheduleData as $m) {
            if (isset($months[$m])) $names[] = $months[$m];
        }

        return implode(', ', $names);
    }

    // Helper: Warna Badge Berdasarkan Jenis Jadwal
    public function getScheduleColor($scheduleData)
    {
        if (empty($scheduleData) || !is_array($scheduleData)) {
            return 'bg-zinc-100 text-zinc-500'; // Tentatif/Insidental
        }

        $count = count($scheduleData);

        if ($count == 12) return 'bg-green-100 text-green-700'; // Rutin
        if ($count == 1) return 'bg-blue-100 text-blue-700'; // Tahunan (sekali)
        if ($count == 2) return 'bg-purple-100 text-purple-700'; // Semester

        return 'bg-orange-100 text-orange-700'; // Insidental/Beberapa kali
    }
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute bottom-[20%] right-[20%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Program Kerja</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                {{-- Garis besar kegiatan yang dirancang untuk mencapai visi organisasi dalam satu periode kepengurusan. --}}
                Program Kegiatan yang dirancang untuk mewujudkan keberhasilan pembinaan generus
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 min-h-screen">
        <div class="container mx-auto px-6">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">

                {{-- Sidebar Navigation --}}
                <div class="lg:col-span-3">
                    <div class="sticky top-24 space-y-1 max-h-[80vh] overflow-y-auto no-scrollbar pr-2">
                        <h3 class="text-lg font-bold text-zinc-700 mb-4 px-4">Bidang Program</h3>
                        @foreach ($this->programs as $category => $items)
                            <a href="#{{ Str::slug($category) }}"
                                class="block px-4 py-2.5 rounded-lg text-zinc-500 hover:bg-white hover:text-primary hover:shadow-sm transition-all text-sm font-medium border border-transparent hover:border-zinc-200">
                                {{ $category }}
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Main Content --}}
                <div class="lg:col-span-9 space-y-16">
                    @forelse ($this->programs as $category => $items)
                        <div id="{{ Str::slug($category) }}" class="scroll-mt-28">
                            <div class="flex items-center gap-4 mb-6 border-b border-zinc-200 pb-4">
                                <div class="w-1.5 h-8 bg-primary rounded-full"></div>
                                <h2 class="text-2xl font-bold text-zinc-700">{{ $category }}</h2>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach ($items as $item)
                                    <div class="bg-white p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-md hover:border-primary/30 transition-all group flex flex-col h-full">

                                        <div class="flex justify-between items-start mb-4">
                                            {{-- Icon --}}
                                            <div class="w-10 h-10 rounded-lg bg-zinc-50 flex items-center justify-center text-zinc-400 group-hover:bg-primary group-hover:text-white transition-colors duration-300 shrink-0">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                                </svg>
                                            </div>

                                            {{-- Badge Jadwal --}}
                                            <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wide {{ $this->getScheduleColor($item->schedule) }}">
                                                {{ $this->formatSchedule($item->schedule) }}
                                            </span>
                                        </div>

                                        <h3 class="text-lg font-bold text-zinc-700 mb-2 group-hover:text-primary transition-colors">
                                            {{ $item->name }}
                                        </h3>

                                        <p class="text-zinc-500 text-sm leading-relaxed mb-4 flex-grow">
                                            {{ $item->description ?? 'Tidak ada deskripsi.' }}
                                        </p>

                                        {{-- Anggaran (Opsional ditampilkan) --}}
                                        {{-- @if($item->budget > 0)
                                            <div class="pt-4 border-t border-zinc-100 mt-auto flex items-center gap-2 text-xs font-mono text-zinc-400">
                                                <span>Anggaran:</span>
                                                <span class="font-semibold text-zinc-600">Rp {{ number_format($item->budget, 0, ',', '.') }}</span>
                                            </div>
                                        @endif --}}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-12 bg-white rounded-xl border border-dashed border-zinc-300">
                            <p class="text-zinc-400">Belum ada program kerja yang diinput.</p>
                        </div>
                    @endforelse
                </div>

            </div>
        </div>
    </section>
</div>
