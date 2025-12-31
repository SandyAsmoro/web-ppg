<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\Location;

new #[Layout('components.layouts.landing')] #[Title('Lokasi & Peta Wilayah - PPG Kediri Barat')]
class extends Component {
    #[Computed]
    public function groupedLocations()
    {
        // Ambil data dengan urutan custom sebelum di-grouping
        $locations = Location::query()->orderByRaw("FIELD(village, 'Pondok Pesantren', 'Bandar', 'Karangsono', 'Mrican', 'Bagol', 'Pojok')")->orderBy('id', 'asc')->get();

        return $locations->groupBy('village');
    }
}; ?>

<div>
    {{-- Header: Tetap Sama --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute top-[10%] left-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>
        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>
        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Lokasi & Peta</h1>
        </div>
    </div>

    {{-- Section: Maps Pusat (Tetap Sama) --}}
    <section class="py-20 bg-zinc-50 relative">
        <div class="container mx-auto px-6">
            <div
                class="bg-white rounded-3xl shadow-2xl border border-zinc-200 overflow-hidden flex flex-col lg:flex-row">
                {{-- Left Panel --}}
                <div class="w-full lg:w-1/3 p-10 bg-zinc-100 flex flex-col justify-center">
                    <div class="mb-8">
                        <span
                            class="inline-block px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-wider mb-4">Sekretariat
                            Pusat</span>
                        <h2 class="text-3xl font-bold text-zinc-700 mb-4">PPG Kediri Barat</h2>
                    </div>
                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="w-10 h-10 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shadow-sm flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-zinc-700">Alamat Lengkap</h4>
                                <p class="text-sm text-zinc-500">Jl. Bandar Kidul II No.38, Bandar Kidul, Kec. Mojoroto,
                                    Kota Kediri, Jawa Timur 63118</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-10">
                        <a href="https://maps.app.goo.gl/ahDezSbzKbKDtnrN8" target="_blank"
                            class="inline-flex items-center justify-center w-full px-6 py-3 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl transition-all shadow-lg shadow-primary/20">
                            Buka di Google Maps
                        </a>
                    </div>
                </div>
                {{-- Right Panel Map --}}
                <div class="w-full lg:w-2/3 h-[400px] lg:h-auto bg-zinc-200 relative">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d247.04167951068487!2d112.00386017978781!3d-7.825039118483167!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7857ead91c7171%3A0x82bcdcecab8b966!2sPONDOK%20PESANTREN%20PELAJAR%20DAN%20MAHASISWA%20%22PPPM%22%20NURUL%20HAKIM%20KEDIRI%20(LDII)!5e0!3m2!1sid!2sid!4v1767156887773!5m2!1sid!2sid"
                        width="100%" height="100%" style="border:0; filter: grayscale(10%) contrast(1.1);"
                        allowfullscreen="" loading="lazy"></iframe>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Groups --}}
    <section class="py-20 bg-white border-t border-zinc-200">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-zinc-700">Daftar Kelompok Binaan</h2>
                <p class="text-zinc-500 mt-2">Sebaran lokasi kegiatan belajar mengajar berdasarkan wilayah desa.</p>
            </div>

            @foreach ($this->groupedLocations as $village => $locations)
                <div class="mb-12">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-1.5 h-8 bg-primary rounded-full"></div>
                        <h3 class="text-2xl font-bold text-zinc-700">{{ $village }}</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                        @foreach ($locations as $item)
                            <div
                                class="bg-zinc-50 p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-md hover:border-primary/30 transition-all group">
                                <div class="flex items-center justify-between mb-4">
                                    <div
                                        class="w-10 h-10 rounded-full bg-white border border-zinc-200 text-primary flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                    </div>
                                </div>
                                <h3
                                    class="text-lg font-bold text-zinc-700 mb-1 group-hover:text-primary transition-colors">
                                    {{ $item->name }}
                                </h3>
                                <p class="text-sm text-zinc-500 mb-4 line-clamp-2 h-10">
                                    {{ $item->address }}
                                </p>
                                @if ($item->map_link)
                                    <a href="{{ $item->map_link }}" target="_blank" rel="noopener noreferrer"
                                        class="text-sm font-medium text-primary hover:underline flex items-center">
                                        Lihat Peta
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                @else
                                    <span class="text-sm text-zinc-400 italic">Peta belum tersedia</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if ($this->groupedLocations->isEmpty())
                <div class="text-center py-12">
                    <p class="text-zinc-400">Belum ada data kelompok yang ditampilkan.</p>
                </div>
            @endif
        </div>
    </section>
</div>
