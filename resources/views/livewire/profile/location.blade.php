<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.landing')] #[Title('Lokasi & Peta Wilayah - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Daftar Kelompok / PAC di Kediri Barat
    // Data ini diambil dari lampiran struktur pengurus sebelumnya
    public $groups = [
        ['name' => 'Pulosari', 'address' => 'Jl. Pulosari No. XX, Kediri', 'map_link' => '#'],
        ['name' => 'Pojok Barat', 'address' => 'Dusun Pojok, Mojoroto', 'map_link' => '#'],
        ['name' => 'Muning', 'address' => 'Jl. Muning, Kediri', 'map_link' => '#'],
        ['name' => 'Templek', 'address' => 'Wilayah Templek, Mrican', 'map_link' => '#'],
        ['name' => 'Bujel', 'address' => 'Kelurahan Bujel, Mojoroto', 'map_link' => '#'],
        ['name' => 'Brojoguno', 'address' => 'Jl. Brojoguno, Kediri', 'map_link' => '#'],
        ['name' => 'Mrican', 'address' => 'Jl. Sersan Bahrun No.63, Mrican, Kec. Mojoroto, Kabupaten Kediri, Jawa Timur 64111', 'map_link' => 'https://maps.app.goo.gl/uW7q8TDu6mneBmG77'],
        ['name' => 'Banyakan', 'address' => 'Banyakan, Kec. Banyakan, Kabupaten Kediri, Jawa Timur 64157', 'map_link' => 'https://maps.app.goo.gl/4QL76jreVV4sGWhv5'],
        ['name' => 'Pilangbangu', 'address' => 'Pilangbangu, Tarokan', 'map_link' => '#'],
        ['name' => 'Bandar Anyar', 'address' => 'Bandar Lor / Kidul', 'map_link' => '#'],
        ['name' => 'PPUQ', 'address' => 'Pondok Pesantren', 'map_link' => '#'],
    ];}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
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
            {{-- <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Pusat koordinasi kegiatan dan pemetaan sebaran <br class="hidden md:block">
                kelompok binaan PPG di wilayah Kediri Barat
            </p> --}}
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 relative">
        <div class="container mx-auto px-6">
            {{-- Card: border-zinc-200 --}}
            <div
                class="bg-white rounded-3xl shadow-2xl border border-zinc-200 overflow-hidden flex flex-col lg:flex-row">

                {{-- Left Panel: bg-zinc-100 (Secondary BG) --}}
                <div class="w-full lg:w-1/3 p-10 bg-zinc-100 flex flex-col justify-center">
                    <div class="mb-8">
                        <span
                            class="inline-block px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-wider mb-4">
                            Sekretariat Pusat
                        </span>
                        {{-- Heading: zinc-700 --}}
                        <h2 class="text-3xl font-bold text-zinc-700 mb-4">PPG Kediri Barat</h2>
                        {{-- <p class="text-zinc-500 leading-relaxed">
                            Pusat koordinasi seluruh kegiatan pembinaan generasi penerus untuk wilayah Kediri bagian
                            barat.
                        </p> --}}
                    </div>

                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            {{-- Icon Box: border-zinc-200 --}}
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
                                <p class="text-sm text-zinc-500">Jl. Masjid No. 123, Kecamatan Mojoroto, Kota Kediri,
                                    Jawa Timur 64111</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div
                                class="w-10 h-10 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shadow-sm flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-zinc-700">Jam Operasional</h4>
                                <p class="text-sm text-zinc-500">Senin - Jumat: 08:00 - 16:00 WIB</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-10">
                        <a href="https://maps.google.com" target="_blank"
                            class="inline-flex items-center justify-center w-full px-6 py-3 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl transition-all shadow-lg shadow-primary/20">
                            Buka di Google Maps
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-2" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="w-full lg:w-2/3 h-[400px] lg:h-auto bg-zinc-200 relative">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d247.04155241842955!2d112.00347818434243!3d-7.825253599917959!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7857ead91c7171%3A0x82bcdcecab8b966!2sPONDOK%20PESANTREN%20PELAJAR%20DAN%20MAHASISWA%20%22PPPM%22%20NURUL%20HAKIM%20KEDIRI%20(LDII)!5e0!3m2!1sid!2sid!4v1765887103905!5m2!1sid!2sid"
                        width="100%" height="100%" style="border:0; filter: grayscale(10%) contrast(1.1);"
                        allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Groups: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 border-t border-zinc-200">
        <div class="container mx-auto px-6">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-zinc-700">Daftar Kelompok Binaan</h2>
                <p class="text-zinc-500 mt-2">Sebaran lokasi kegiatan belajar mengajar di wilayah Kediri Barat</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @foreach ($groups as $group)
                    {{-- Card: border-zinc-200 --}}
                    <div
                        class="bg-white p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-md hover:border-primary/30 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div
                                class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                            {{-- <span class="text-xs font-semibold text-zinc-400 bg-zinc-100 px-2 py-1 rounded">PAC</span> --}}
                        </div>
                        <h3 class="text-lg font-bold text-zinc-700 mb-1 group-hover:text-primary transition-colors">
                            {{ $group['name'] }}
                        </h3>
                        <p class="text-sm text-zinc-500 mb-4 line-clamp-1">
                            {{ $group['address'] }}
                        </p>
                        <a href="{{ $group['map_link'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-sm font-medium text-primary hover:underline flex items-center">
                                Lihat Peta
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
